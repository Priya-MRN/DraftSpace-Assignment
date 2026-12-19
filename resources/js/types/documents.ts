/** Tiptap / ProseMirror document tree, stored as-is in documents.content. */
export interface EditorDocument {
    type: 'doc';
    content?: Record<string, unknown>[];
}

export type SharePermission = 'viewer' | 'editor';
export type DocumentAccess = 'owner' | SharePermission;

export interface Person {
    name: string;
    email: string;
}

export interface OwnedDocumentSummary {
    id: number;
    title: string;
    updated_at: string;
    shares_count: number;
}

export interface SharedDocumentSummary {
    id: number;
    title: string;
    updated_at: string;
    owner: Person;
    permission: SharePermission;
}

export interface DocumentDetail {
    id: number;
    title: string;
    content: EditorDocument;
    updated_at: string;
}

export interface DocumentShare {
    id: number;
    user: Person;
    permission: SharePermission;
}
