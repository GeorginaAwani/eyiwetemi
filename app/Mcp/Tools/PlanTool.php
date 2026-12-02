<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * The base of every plan tool. Only the author gets through, a work is found by its slug, and every id is looked up
 * inside that work, so another work's records are never touched. Each change is checked with the rules of the Form
 * Request the admin uses for the same change.
 */
abstract class PlanTool extends Tool
{
    final public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAuthor()) {
            return Response::error('Only the author can use the plan tools.');
        }

        return $this->perform($request);
    }

    abstract protected function perform(Request $request): Response|ResponseFactory;

    /**
     * The author making the request; only reached after handle() has checked it.
     */
    protected function author(Request $request): User
    {
        /** @var User $author */
        $author = $request->user();

        return $author;
    }

    /**
     * The work with this slug, or an error that says where to find the slugs.
     */
    protected function work(Request $request): Work
    {
        $slug = (string) $request->get('work');
        $work = Work::query()->firstWhere('slug', $slug);

        if ($work === null) {
            throw ValidationException::withMessages(['work' => "There is no work with the slug “{$slug}”. Call list_works to see the slugs."]);
        }

        return $work;
    }

    /**
     * The record an id names, if it is one of the given records. Anything else (another work's, or none) is refused.
     *
     * @param  Builder<Model>|Relation<Model, Work, mixed>  $records
     */
    protected function owned(Builder|Relation $records, Request $request, string $field, string $label): Model
    {
        $id = (int) $request->get($field);
        $record = $records->whereKey($id)->first();

        if ($record === null) {
            throw ValidationException::withMessages([$field => "There is no {$label} {$id} in this work. Call read_plan to see the ids."]);
        }

        return $record;
    }

    /**
     * The arguments the caller sent, renamed to the Form Request's own fields. Arguments left out stay out, so an update
     * changes only what it names.
     *
     * @param  array<string, string>  $fields  Form Request field => tool argument
     * @return array<string, mixed>
     */
    protected function sent(Request $request, array $fields): array
    {
        $arguments = $request->all();
        $input = [];

        foreach ($fields as $field => $argument) {
            if (array_key_exists($argument, $arguments)) {
                $input[$field] = $arguments[$argument];
            }
        }

        return $input;
    }

    /**
     * Checks the input with a Form Request's rules and messages, for the given work (if any), and returns what passes.
     *
     * @param  class-string<FormRequest>  $formRequest
     * @param  array<string, mixed>  $input  the Form Request's own field names
     * @param  array<string, string>  $names  how a field is named in a message, where the tool names it differently
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function validated(string $formRequest, array $input, ?Work $work = null, array $names = []): array
    {
        $validating = $formRequest::create('/', 'POST', $input);
        $route = (new Route('POST', '/', ['uses' => static fn () => null]))->bind(HttpRequest::create('/', 'POST'));

        if ($work !== null) {
            $route->setParameter('work', $work);
        }

        $validating->setRouteResolver(fn () => $route);

        return Validator::make($input, $validating->rules(), $validating->messages(), $names)->validate();
    }
}
