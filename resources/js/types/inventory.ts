export type AssetStatusValue =
    | 'disponible'
    | 'asignado'
    | 'en_reparacion'
    | 'dado_de_baja';

export type AssetMovementTypeValue =
    | 'alta'
    | 'asignacion'
    | 'traslado'
    | 'cambio_estado'
    | 'baja';

export type OptionItem = {
    id: number;
    name: string;
    code?: string;
    branch_id?: number | null;
    area_id?: number | null;
    is_active?: boolean;
};

export type StatusOption = {
    value: AssetStatusValue;
    label: string;
};

export type AssetFormOptions = {
    branches: OptionItem[];
    areas: OptionItem[];
    responsibles: OptionItem[];
    statuses: StatusOption[];
};

export type Branch = {
    id: number;
    name: string;
    code: string;
    address: string | null;
    is_active: boolean;
    areas_count?: number;
    assets_count?: number;
    areas?: Area[];
};

export type Area = {
    id: number;
    branch_id: number;
    name: string;
    code: string;
    is_active: boolean;
    assets_count?: number;
    branch?: Pick<Branch, 'id' | 'name' | 'code'>;
};

export type Responsible = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    branch_id: number | null;
    area_id: number | null;
    is_active: boolean;
    assets_count?: number;
    branch?: Pick<Branch, 'id' | 'name'> | null;
    area?: Pick<Area, 'id' | 'name'> | null;
};

export type AssetImage = {
    id: number;
    asset_id: number;
    original_name: string;
    mime_type: string;
    size: number;
    sort_order: number;
    url: string;
};

export type Asset = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    serial_number: string | null;
    brand: string | null;
    model: string | null;
    status: AssetStatusValue;
    branch_id: number;
    area_id: number;
    responsible_id: number | null;
    acquired_at: string | null;
    notes: string | null;
    branch?: Pick<Branch, 'id' | 'name' | 'code'>;
    area?: Pick<Area, 'id' | 'name' | 'code'>;
    responsible?: Pick<Responsible, 'id' | 'name'> | null;
    movements?: AssetMovement[];
    images?: AssetImage[];
    cover_image?: AssetImage | null;
};

export type AssetMovement = {
    id: number;
    type: AssetMovementTypeValue;
    notes: string | null;
    created_at: string;
    from_status: AssetStatusValue | null;
    to_status: AssetStatusValue | null;
    user?: { id: number; name: string };
    asset?: Pick<Asset, 'id' | 'code' | 'name'>;
    from_branch?: Pick<Branch, 'id' | 'name'> | null;
    to_branch?: Pick<Branch, 'id' | 'name'> | null;
    from_area?: Pick<Area, 'id' | 'name'> | null;
    to_area?: Pick<Area, 'id' | 'name'> | null;
    from_responsible?: Pick<Responsible, 'id' | 'name'> | null;
    to_responsible?: Pick<Responsible, 'id' | 'name'> | null;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
};
