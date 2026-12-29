import { slugify } from '@/mixins/slug';

export interface Position {
    id: number;
    title: string;
    description?: string | null;
}

export interface Role {
    id: number;
    /** Sent to the API as `position`, which matches it against positions.title exactly. */
    title: string;
    /** The title without a trailing "(PT)", for headings. */
    name: string;
    /** "PT" from "Physical Therapist (PT)", else the initials of the title. */
    abbr: string;
    description: string;
    slug: string;
}

export function toRole(position: Position): Role {
    const title = position.title.trim();
    const paren = title.match(/^(.*?)\s*\(([^)]+)\)\s*$/);
    const name = paren ? paren[1] : title;
    const abbr = paren
        ? paren[2]
        : name.split(/[\s\-/]+/).filter(w => /^[A-Za-z]/.test(w)).map(w => w[0].toUpperCase()).join('').slice(0, 4);

    return {
        id: position.id,
        title,
        name,
        abbr,
        description: position.description ?? '',
        slug: slugify(title),
    };
}

/** The role a `?role=` link from an ad names: its abbreviation (pt) or its slug. */
export function findRole(roles: Role[], key: string | null): Role | undefined {
    if (!key) return undefined;
    const k = key.trim().toLowerCase();
    return roles.find(r => r.abbr.toLowerCase() === k || r.slug === k);
}
