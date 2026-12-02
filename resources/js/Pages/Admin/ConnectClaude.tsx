import { Head } from '@inertiajs/react';
import AdminTop from '../../Components/admin/AdminTop';

type Props = {
    isAuthor: boolean;
    state: string;
    clientId: string;
    authToken: string;
    csrfToken: string;
    approveUrl: string;
    denyUrl: string;
    homeUrl: string;
};

/**
 * The consent screen for connecting Claude to the plans. Only the author gets Allow and Cancel; anyone else is told
 * why not. Both answers are plain form posts, because they end on Claude's own page, not this one.
 */
export default function ConnectClaude({ isAuthor, state, clientId, authToken, csrfToken, approveUrl, denyUrl, homeUrl }: Props) {
    const fields = (
        <>
            <input type="hidden" name="_token" value={csrfToken} />
            <input type="hidden" name="state" value={state} />
            <input type="hidden" name="client_id" value={clientId} />
            <input type="hidden" name="auth_token" value={authToken} />
        </>
    );

    return (
        <>
            <Head title="Connect Claude" />
            <main className="ad-page">
                <AdminTop />
                <div className="ad-form">
                    <h1 className="ad-h settle">{isAuthor ? 'Let Claude read and edit your book plans?' : 'Only the author can connect Claude.'}</h1>

                    {isAuthor ? (
                        <div className="ad-alt">
                            <form method="post" action={approveUrl}>
                                {fields}
                                <button className="k-btn" type="submit">
                                    Allow
                                </button>
                            </form>
                            <form method="post" action={denyUrl}>
                                {fields}
                                <input type="hidden" name="_method" value="DELETE" />
                                <button className="ad-a" type="submit">
                                    Cancel
                                </button>
                            </form>
                        </div>
                    ) : (
                        <div className="ad-alt">
                            <a className="ad-a" href={homeUrl}>
                                Back to the site
                            </a>
                        </div>
                    )}
                </div>
            </main>
        </>
    );
}
