const AVATAR_COLORS = ['#4b45d6', '#0f766e', '#b4468b', '#8f5f12', '#2563eb'];

/** Chaque personne garde sa couleur d'un écran à l'autre. */
export function avatarColor(userId: number): string {
    return AVATAR_COLORS[userId % AVATAR_COLORS.length];
}
