<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeEmailRequest;
use App\Http\Requests\ChangeNameRequest;
use App\Http\Requests\ChangeNotificationRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ChangeReadingRequest;
use App\Http\Requests\DeleteAccountRequest;
use App\Mail\ConfirmEmailChange;
use App\Models\Comment;
use App\Models\User;
use App\Models\UsernameHold;
use App\Rules\Username;
use App\Support\OtherSessions;
use App\Support\Preferences;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The reader's Settings page, answered as JSON: name, username, email, password, photo, notices and reading,
 * and deleting the account. Every change is for the signed-in reader, except the link in the email, which
 * is checked by its signature instead.
 */
class SettingsController extends Controller
{
    /**
     * Change the name shown on the account.
     */
    public function name(ChangeNameRequest $request): JsonResponse
    {
        $user = $this->user($request);
        $user->forceFill(['name' => $request->string('name')->toString()])->save();

        return response()->json(['name' => $user->name]);
    }

    /**
     * Change the username. The old one is held for 30 days so nobody else can take it straight away,
     * and the next change waits 30 days after this one.
     */
    public function username(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $days = (int) config('eyiwetemi.username_hold_days');
        $username = $request->string('username')->trim()->lower()->toString();

        if ($user->username_changed_at !== null && $user->username_changed_at->copy()->addDays($days)->isFuture()) {
            $this->invalid('username', 'You can change it again from '.$this->shortDate($user->username_changed_at->copy()->addDays($days)));
        }

        if ($username === Str::lower($user->username)) {
            $this->invalid('username', 'That’s your username now.');
        }

        $request->merge(['username' => $username]);
        $request->validate(['username' => [new Username($user)]]);

        $oldUsername = $user->username;
        $holdUntil = now()->addDays($days);

        DB::transaction(function () use ($user, $username, $oldUsername, $holdUntil): void {
            UsernameHold::query()->updateOrCreate(
                ['username' => $oldUsername],
                ['user_id' => $user->id, 'released_at' => $holdUntil],
            );

            /* taking back a name you left: it's yours again, not held */
            UsernameHold::query()->where('username', $username)->where('user_id', $user->id)->delete();
            $user->forceFill(['username' => $username, 'username_changed_at' => now()])->save();
        });

        return response()->json([
            'username' => $username,
            'nextChange' => $this->shortDate(now()->addDays($days)),
        ]);
    }

    /**
     * Ask to change the email. Nothing changes until the new address opens the link in its email.
     */
    public function email(ChangeEmailRequest $request): JsonResponse
    {
        $user = $this->user($request);

        if ($user->password === null) {
            $this->invalid('password', 'Add a password first.');
        }

        $request->validate(['password' => ['required', 'current_password']], [
            'password.required' => 'Type your password.',
            'password.current_password' => 'That password doesn’t match.',
        ]);

        $email = $request->string('email')->toString();
        $user->forceFill(['pending_email' => $email])->save();
        $this->sendEmailConfirmation($user, $email);

        return response()->json(['pending' => $email]);
    }

    /**
     * Send the confirmation to the waiting address again.
     */
    public function resendEmail(Request $request): JsonResponse
    {
        $user = $this->user($request);

        if ($user->pending_email === null) {
            $this->invalid('email', 'There’s no change waiting.');
        }

        $this->sendEmailConfirmation($user, $user->pending_email);

        return response()->json(['pending' => $user->pending_email]);
    }

    /**
     * Drop the email change that is waiting.
     */
    public function cancelEmail(Request $request): JsonResponse
    {
        $this->user($request)->forceFill(['pending_email' => null])->save();

        return response()->json(['pending' => null]);
    }

    /**
     * The link in the email: the address becomes the account's email, if it is still the one waiting
     * and nobody else has it. Opened from an email, so it doesn't need a sign-in.
     */
    public function confirmEmail(Request $request, User $user): RedirectResponse
    {
        $email = Str::lower(trim((string) $request->query('email')));
        $taken = User::query()->where('email', $email)->whereKeyNot($user->id)->exists();

        if ($user->pending_email !== $email || $taken) {
            return redirect()->to('/settings')->with('status', 'That link has expired.');
        }

        $user->forceFill(['email' => $email, 'email_verified_at' => now(), 'pending_email' => null])->save();

        return redirect()->to('/settings')->with('status', 'Your email is changed.');
    }

    /**
     * Set a new password, or add one to a Google-only account (which needs no current password).
     * The reader stays signed in.
     */
    public function password(ChangePasswordRequest $request): JsonResponse
    {
        $user = $this->user($request);

        $user->forceFill(['password' => $request->input('password')])->save();
        OtherSessions::end($user, $request->session()->getId());

        return response()->json(['ok' => true]);
    }

    /**
     * A new random avatar: the seed the picture is drawn from.
     */
    public function photo(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $user->forceFill(['avatar_seed' => Str::random(16)])->save();

        return response()->json(['seed' => $user->avatar_seed]);
    }

    /**
     * Switch one notice on or off, for the site or for email.
     */
    public function notifications(ChangeNotificationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = $this->user($request);
        $preferences = $user->preferences ?? [];
        $preferences['notifications'][$data['key']] = $request->boolean('on');
        $user->forceFill(['preferences' => $preferences])->save();

        return response()->json(['notifications' => Preferences::notificationsFor($user)]);
    }

    /**
     * How a chapter reads: only the settings sent are changed, the rest stay as they were.
     */
    public function reading(ChangeReadingRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['size'])) {
            $data['size'] = (int) $data['size'];
        }

        $user = $this->user($request);
        $preferences = $user->preferences ?? [];
        $preferences['reading'] = array_merge($preferences['reading'] ?? [], $data);
        $user->forceFill(['preferences' => $preferences])->save();

        return response()->json(['reading' => Preferences::readingFor($user)]);
    }

    /**
     * Delete the account. Their own comments are blanked and removed, so replies from others stay under
     * "Comment deleted". Then they are signed out.
     */
    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        $user = $this->user($request);

        DB::transaction(function () use ($user): void {
            $user->comments()->withTrashed()->get()->each(function (Comment $comment): void {
                $comment->forceFill(['body' => null])->save();

                if (! $comment->trashed()) {
                    $comment->delete();
                }
            });

            // Signed out before the row goes: logging out after the delete would write the remember token back.
            Auth::guard('web')->logout();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['redirect' => '/']);
    }

    /**
     * The confirmation link works for a day and only for the address it was sent to.
     */
    private function sendEmailConfirmation(User $user, string $email): void
    {
        $confirmUrl = URL::temporarySignedRoute('settings.email.confirm', now()->addDay(), [
            'user' => $user->getKey(),
            'email' => $email,
        ]);

        Mail::to($email)->queue(new ConfirmEmailChange($confirmUrl));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /**
     * A date the way the site writes it, in West Africa Time: "23 Dec".
     */
    private function shortDate(CarbonInterface $at): string
    {
        return $at->timezone(config('eyiwetemi.timezone'))->format('j M');
    }

    /**
     * @throws ValidationException
     */
    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
