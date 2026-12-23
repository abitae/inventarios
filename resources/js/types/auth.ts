export type Permission =
    | 'manage-assets'
    | 'retire-assets'
    | 'manage-catalogs'
    | 'close-counts'
    | 'manage-users';

export type UserRoleValue = 'administrador' | 'operador' | 'consulta';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role: UserRoleValue;
    is_active: boolean;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    permissions: Permission[];
};
