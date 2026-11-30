export type SymbolTag =
    | 'crow'
    | 'magic'
    | 'warding'
    | 'mask'
    | 'melee'
    | 'missile'
    | 'negative'
    | 'fortitude'
    | 'positive'
    | 'pulse'
    | 'ram'
    | 'signatureaction'
    | 'soulstone'
    | 'tome'
    | 'unusualdefense'
    | 'endofactivation'
    | 'endofturn'
    | 'specifictime';

export interface LinkableEntity {
    id: number;
    title: string;
    display_name?: string;
    slug: string;
}
