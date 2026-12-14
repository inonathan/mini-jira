/**
 * Ajoute le projet courant aux liens des pages d'équipe (Projets, Membres, Rôles) :
 * le menu garde ainsi le même projet, quoi qu'il ait été préchargé ou mis en cache avant.
 */
export function withProject(url: string, projectKey?: string | null): string {
    if (!projectKey) {
        return url;
    }

    return `${url}${url.includes('?') ? '&' : '?'}project=${encodeURIComponent(projectKey)}`;
}
