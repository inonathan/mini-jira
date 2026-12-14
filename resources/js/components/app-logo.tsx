/** Marque : pastille « A » et nom en serif, sigle du projet en mono. */
export default function AppLogo() {
    return (
        <>
            <span
                aria-hidden="true"
                className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary font-serif text-xl text-primary-foreground"
            >
                A
            </span>
            <span className="grid grid-cols-1 text-left leading-none">
                <span className="font-serif text-[19px]">Atelier</span>
                <span className="mt-1 font-mono text-[9px] tracking-[0.12em] text-sidebar-foreground uppercase">
                    mini-jira
                </span>
            </span>
        </>
    );
}
