import { Head, usePage } from "@inertiajs/react";
import { lazy, ReactNode, Suspense, useEffect, useState } from "react";
import Footer from "@/Components/site/Footer";
import Header from "@/Components/site/Header";
import NoticeLine from "@/Components/site/NoticeLine";
import { countPage } from "@/lib/count";
import { resumePending } from "@/lib/live";
import { prefersReducedMotion, watchReveals } from "@/lib/motion";
import { SignInDetail } from "@/lib/signin";
import { FooterPage, Section } from "@/types/site";

/* the sign-in card and search are code the first page doesn't need: they load when first asked for, or as the header's tools are reached */
const SignIn = lazy(() => import("@/Components/site/SignIn"));
const Search = lazy(() => import("@/Components/site/Search"));

type Props = {
    /** The page title; the site name follows it. Home passes none. */
    title?: string;
    children: ReactNode;
    /** Which header item is the page you're on. */
    section?: Section;
    /** Which footer link is the page you're on. */
    footer?: FooterPage;
    /** Reading pages don't show the notice line. */
    notice?: boolean;
    /** What sits in the notice spot when there's no notice (Home: the newest note). */
    noteLine?: ReactNode;
    /** The email pages leave the footer's sign-up out. */
    newsletter?: boolean;
};

/** The reading site's frame: header, the notice line, the page, the footer. */
export default function SiteLayout({
    title,
    children,
    section,
    footer,
    notice = true,
    noteLine,
    newsletter = true,
}: Props) {
    const { url, props } = usePage();
    const signedIn = props.auth.user !== null;
    /* arriving with something to finish (back from Google, a reset link, a private page): the card opens by itself */
    const arriving = Boolean((props as { signin?: unknown }).signin) && !signedIn;

    /* once asked for, the card and search stay mounted; each new request is a new value they open on */
    const [signInAsked, setSignInAsked] = useState<SignInDetail | null>(null);
    const [signInReady, setSignInReady] = useState(false);
    const [searchAsked, setSearchAsked] = useState(0);
    const [searchReady, setSearchReady] = useState(false);

    /* each page's lines and pictures settle in as they come into view */
    useEffect(() => watchReveals(), [url]);
    /* a visit to a site page is counted as it opens */
    useEffect(() => countPage(url), [url]);

    /* Sign in buttons, and anything that needs you signed in: signed in, it carries on; signed out, the card opens */
    useEffect(() => {
        const onAsk = (e: Event) => {
            const detail = (e as CustomEvent<SignInDetail>).detail ?? {};
            if (signedIn) {
                detail.then?.();

                return;
            }
            setSignInReady(true);
            setSignInAsked({ ...detail });
        };
        window.addEventListener("eyi:signin", onAsk);

        return () => window.removeEventListener("eyi:signin", onAsk);
    }, [signedIn]);

    /* the magnifier, or "/" (not while typing) */
    useEffect(() => {
        const ask = () => {
            setSearchReady(true);
            setSearchAsked((n) => n + 1);
        };
        const onKey = (e: KeyboardEvent) => {
            const typing = e.target instanceof HTMLElement && (e.target.isContentEditable || ["INPUT", "TEXTAREA", "SELECT"].includes(e.target.tagName));
            if (e.key === "/" && !typing && !e.metaKey && !e.ctrlKey && !e.altKey) {
                e.preventDefault();
                ask();
            }
        };
        window.addEventListener("eyi:search", ask);
        window.addEventListener("keydown", onKey);

        return () => {
            window.removeEventListener("eyi:search", ask);
            window.removeEventListener("keydown", onKey);
        };
    }, []);

    /* signed in (here, or back from Google): the Like, Follow or comment you tapped carries on */
    useEffect(() => {
        if (!signedIn) {
            return;
        }
        const t = window.setTimeout(resumePending, prefersReducedMotion() ? 300 : 700);

        return () => window.clearTimeout(t);
    }, [signedIn]);

    /* the first hover or focus on the header's tools fetches both, so the first open doesn't wait for them */
    useEffect(() => {
        let warmed = false;
        const warm = (e: Event) => {
            if (warmed || !(e.target instanceof Element) || !e.target.closest(".tools")) {
                return;
            }
            warmed = true;
            void import("@/Components/site/SignIn");
            void import("@/Components/site/Search");
        };
        document.addEventListener("pointerover", warm);
        document.addEventListener("focusin", warm);

        return () => {
            document.removeEventListener("pointerover", warm);
            document.removeEventListener("focusin", warm);
        };
    }, []);

    return (
        <>
            <Head title={title ?? ""} />
            <Header current={section} />
            <main key={url}>
                {notice ? <NoticeLine fallback={noteLine} /> : noteLine}
                {children}
            </main>
            <Footer key={`f-${url}`} current={footer} newsletter={newsletter} />
            <Suspense fallback={null}>{searchReady && <Search ask={searchAsked} />}</Suspense>
            <Suspense fallback={null}>{(signInReady || arriving) && <SignIn asked={signInAsked} />}</Suspense>
        </>
    );
}
