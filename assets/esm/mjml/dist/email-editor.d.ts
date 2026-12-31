import { Component } from 'vue';
import { ComponentOptionsMixin } from 'vue';
import { ComponentProvideOptions } from 'vue';
import { DefineComponent } from 'vue';
import { Node as Node_2 } from '@tiptap/core';
import { PublicProps } from 'vue';
import { Ref } from 'vue';

declare type __VLS_Props = {
    modelValue: string;
    designJson?: Record<string, unknown> | null;
    variables?: string[];
    labels?: Partial<EditorLabels>;
    label?: string;
    required?: boolean;
    theme?: Partial<ThemeConfig>;
    plugins?: Plugin_2[];
    onImageUpload?: ImageUploadHandler;
    onBrowseAssets?: BrowseAssetsHandler;
    mergeTags?: MergeTag[];
    aiProvider?: AiProvider;
};

/** A file attached to a chat message (image, PDF, etc.) */
export declare interface AiAttachment {
    /** MIME type of the file (e.g. 'image/png', 'application/pdf') */
    mimeType: string;
    /** Base64-encoded file data */
    data: string;
    /** Original file name for display */
    name?: string;
}

export declare interface AiChatMessage {
    role: 'user' | 'assistant';
    content: string;
    /** Optional file attachments (images, documents) for multimodal AI */
    attachments?: AiAttachment[];
}

export declare class AiParseError extends Error {
    readonly rawResponse?: string | undefined;
    constructor(message: string, rawResponse?: string | undefined);
}

export declare interface AiProvider {
    /** Generate text from a prompt and optional context */
    generateText: (prompt: string, context?: string) => Promise<string>;
    /** Generate subject line suggestions from email content */
    generateSubjectLine?: (emailContent: string) => Promise<string[]>;
    /** Improve existing text with an instruction */
    improveText?: (text: string, instruction: string) => Promise<string>;
    /** Generate a complete email template from a multi-turn conversation */
    generateTemplate?: (messages: AiChatMessage[], systemPrompt: string) => Promise<string>;
    /** Optional streaming variant for better UX */
    generateTemplateStream?: (messages: AiChatMessage[], systemPrompt: string) => AsyncIterable<string>;
}

export declare const AWS_SES_PRESET: EspPreset;

export declare type BlockCategory = string;

export declare interface BlockCategoryDefinition {
    id: string;
    /** Label key (resolved via EditorLabels) or raw display string */
    label: string;
    /** Lucide icon name */
    icon: string;
    /** Sort order (lower = first) */
    order?: number;
}

export declare interface BlockDefinition {
    id: string;
    /** Label key (resolved via EditorLabels) or raw display string */
    label: string;
    category: BlockCategory;
    /** Lucide icon name */
    icon: string;
    /** Factory returning node(s) to insert */
    factory: () => EmailNode | EmailNode[];
}

export declare const BREVO_PRESET: EspPreset;

export declare type BrowseAssetsHandler = () => Promise<string | null>;

export declare interface BuildSystemPromptOptions {
    mergeTags?: MergeTag[];
    promptPrefix?: string;
    promptSuffix?: string;
}

export declare function buildTemplateSystemPrompt(options?: BuildSystemPromptOptions): string;

/** Deep clone a subtree, generating fresh IDs for every node. */
export declare function cloneSubtree(node: EmailNode): EmailNode;

export declare function compileMjml(source: string): Promise<MjmlCompilationResult>;

export declare interface ConditionalRule {
    /** Merge tag value to check, e.g. "{{plan}}" */
    variable: string;
    /** Comparison operator */
    operator: 'equals' | 'not_equals' | 'contains' | 'not_contains' | 'exists' | 'not_exists';
    /** Value to compare against (not used for exists/not_exists) */
    value?: string;
}

/** Node types that are structural containers */
export declare const CONTAINER_NODE_TYPES: EmailNodeType[];

/**
 * Node types that can contain rich HTML content.
 *
 * `mj-raw` belongs here even though its content is not "rich": it is the only way to put HTML into a
 * template that MJML must pass through untouched, and without it the parser treats the element as a
 * container, finds no MJML children, and stores nothing. Measured before this changed: a document
 * containing `<mj-raw><table>…</table></mj-raw>` round-tripped to `<mj-raw></mj-raw>` — the content was
 * deleted, silently, by opening the template in the editor.
 */
export declare const CONTENT_NODE_TYPES: EmailNodeType[];

export declare function createButton(text?: string, attributes?: Record<string, string>): EmailNode;

export declare function createColumn(children?: EmailNode[], attributes?: Record<string, string>): EmailNode;

/** Create the default starter document */
export declare function createDefaultDocument(): EmailDocument;

export declare function createDivider(attributes?: Record<string, string>): EmailNode;

export declare function createHero(children?: EmailNode[], attributes?: Record<string, string>): EmailNode;

export declare function createImage(attributes?: Record<string, string>): EmailNode;

export declare function createSection(children?: EmailNode[], attributes?: Record<string, string>): EmailNode;

export declare function createSocial(elements?: EmailNode[], attributes?: Record<string, string>): EmailNode;

export declare function createSpacer(attributes?: Record<string, string>): EmailNode;

export declare function createText(htmlContent?: string, attributes?: Record<string, string>): EmailNode;

export declare function createWrapper(children?: EmailNode[], attributes?: Record<string, string>): EmailNode;

export declare const DEFAULT_LABELS: EditorLabels;

export declare const DEFAULT_THEME: Required<ThemeConfig>;

export declare function documentToMjml(doc: EmailDocument): string;

export declare interface EditorEventMap {
    'editor:ready': {
        document: EmailDocument;
    };
    'editor:change': {
        document: EmailDocument;
    };
    'node:selected': {
        nodeId: NodeId;
        node: EmailNode;
    };
    'node:deselected': {
        nodeId: NodeId;
    };
    'node:deleted': {
        nodeId: NodeId;
    };
    'node:moved': {
        nodeId: NodeId;
        fromParentId: NodeId;
        toParentId: NodeId;
    };
    'node:duplicated': {
        originalId: NodeId;
        newId: NodeId;
    };
    'block:dropped': {
        blockId: string;
        parentId: NodeId;
    };
    'history:undo': {
        canUndo: boolean;
        canRedo: boolean;
    };
    'history:redo': {
        canUndo: boolean;
        canRedo: boolean;
    };
    'property:changed': {
        nodeId: NodeId;
        key: string;
        value: string;
    };
}

export declare interface EditorLabels {
    blocks: string;
    styles: string;
    layers: string;
    search_blocks: string;
    undo: string;
    redo: string;
    editor_title: string;
    code: string;
    fullscreen: string;
    desktop: string;
    tablet: string;
    mobile: string;
    init_error: string;
    templates: string;
    starter_templates: string;
    no_blocks_found: string;
    category_layout: string;
    category_content: string;
    category_composite: string;
    category_variable: string;
    block_layout_1_col: string;
    block_layout_2_col: string;
    block_layout_3_col: string;
    block_layout_4_col: string;
    block_layout_sidebar_left: string;
    block_layout_sidebar_right: string;
    block_content_text: string;
    block_content_image: string;
    block_content_button: string;
    block_content_divider: string;
    block_content_spacer: string;
    block_content_social: string;
    block_content_hero: string;
    block_comp_header: string;
    block_comp_header_nav: string;
    block_comp_hero_banner: string;
    block_comp_hero_gradient: string;
    block_comp_image_text: string;
    block_comp_text_image: string;
    block_comp_cta: string;
    block_comp_image_grid: string;
    block_comp_features: string;
    block_comp_testimonial: string;
    block_comp_pricing: string;
    block_comp_promo_code: string;
    block_comp_video: string;
    block_comp_social: string;
    block_comp_footer: string;
    block_comp_footer_simple: string;
    block_comp_separator: string;
    block_comp_product_card: string;
    block_comp_notification: string;
    block_comp_stats: string;
    block_comp_announcement: string;
    block_comp_steps: string;
    block_comp_order: string;
    block_comp_faq: string;
    block_comp_team: string;
    block_comp_countdown: string;
    block_comp_review: string;
    block_comp_mobile_app: string;
    node_mj_body: string;
    node_mj_section: string;
    node_mj_column: string;
    node_mj_text: string;
    node_mj_image: string;
    node_mj_button: string;
    node_mj_divider: string;
    node_mj_spacer: string;
    node_mj_social: string;
    node_mj_social_element: string;
    node_mj_hero: string;
    node_mj_raw: string;
    node_mj_wrapper: string;
    group_background: string;
    group_spacing: string;
    group_border: string;
    group_text: string;
    group_dimensions: string;
    group_layout: string;
    group_image: string;
    group_link: string;
    group_style: string;
    group_network: string;
    prop_background_color: string;
    prop_background_url: string;
    prop_background_size: string;
    prop_background_repeat: string;
    prop_background_height: string;
    prop_background_width: string;
    prop_padding: string;
    prop_border: string;
    prop_border_radius: string;
    prop_border_color: string;
    prop_border_width: string;
    prop_border_style: string;
    prop_full_width: string;
    prop_direction: string;
    prop_width: string;
    prop_height: string;
    prop_color: string;
    prop_font_family: string;
    prop_font_size: string;
    prop_font_weight: string;
    prop_line_height: string;
    prop_letter_spacing: string;
    prop_align: string;
    prop_vertical_align: string;
    prop_src: string;
    prop_alt: string;
    prop_href: string;
    prop_inner_padding: string;
    prop_outer_padding: string;
    prop_text_transform: string;
    prop_inner_background_color: string;
    prop_icon_size: string;
    prop_mode: string;
    prop_social_name: string;
    prop_custom_icon: string;
    align_left: string;
    align_center: string;
    align_right: string;
    vertical_top: string;
    vertical_middle: string;
    vertical_bottom: string;
    border_solid: string;
    border_dashed: string;
    border_dotted: string;
    bg_size_auto: string;
    bg_size_cover: string;
    bg_size_contain: string;
    bg_repeat_none: string;
    bg_repeat_repeat: string;
    bg_repeat_x: string;
    bg_repeat_y: string;
    direction_ltr: string;
    direction_rtl: string;
    mode_horizontal: string;
    mode_vertical: string;
    mode_fixed: string;
    mode_fluid: string;
    transform_none: string;
    transform_uppercase: string;
    transform_lowercase: string;
    transform_capitalize: string;
    font_default: string;
    toggle_yes: string;
    toggle_no: string;
    delete_node: string;
    duplicate_node: string;
    move_up: string;
    move_down: string;
    select_parent: string;
    content_label: string;
    close: string;
    global_styles: string;
    inbox_preview: string;
    preview_text: string;
    preview_text_placeholder: string;
    preview_text_hint: string;
    colors: string;
    email_background: string;
    text_color: string;
    typography: string;
    default_font: string;
    select_element_hint: string;
    section_label: string;
    column_label: string;
    empty_canvas_hint: string;
    merge_tags: string;
    merge_tags_empty: string;
    insert_merge_tag: string;
    image_upload: string;
    image_browse: string;
    image_drop_hint: string;
    image_uploading: string;
    image_upload_error: string;
    image_max_size: string;
    image_invalid_type: string;
    image_remove: string;
    image_change: string;
    image_no_preview: string;
    condition: string;
    condition_add: string;
    condition_remove: string;
    condition_variable: string;
    condition_operator: string;
    condition_value: string;
    condition_equals: string;
    condition_not_equals: string;
    condition_contains: string;
    condition_not_contains: string;
    condition_exists: string;
    condition_not_exists: string;
    condition_active: string;
    ai_generate: string;
    ai_improve: string;
    ai_shorten: string;
    ai_expand: string;
    ai_translate: string;
    ai_prompt_placeholder: string;
    ai_loading: string;
    ai_error: string;
    ai_chat: string;
    ai_chat_placeholder: string;
    ai_chat_send: string;
    ai_chat_apply: string;
    ai_chat_discard: string;
    ai_chat_new: string;
    ai_chat_thinking: string;
    ai_chat_success: string;
    ai_chat_parse_error: string;
    ai_chat_welcome: string;
    ai_chat_welcome_hint: string;
    ai_chat_retry: string;
    ai_chat_context_sent: string;
    ai_chat_attach: string;
    ai_chat_attach_hint: string;
    ai_chat_file_too_large: string;
    ai_chat_preview: string;
    ai_chat_preview_hint: string;
    dark_mode_preview: string;
    loading: string;
    bold: string;
    italic: string;
    underline: string;
    strikethrough: string;
    link: string;
    unlink: string;
    align_text_left: string;
    align_text_center: string;
    align_text_right: string;
    text_color_label: string;
    link_url_prompt: string;
}

/** The shape of designJson emitted and received by the editor */
export declare interface EmailDesignJson {
    /** Discriminator to distinguish from old GrapesJS data */
    _editor: 'mesagoo-email-editor';
    _version: 1;
    document: EmailDocument;
}

export declare interface EmailDocument {
    /** Schema version for future migrations */
    version: 1;
    /** Global styles applied to <mj-head> */
    headAttributes: EmailHeadAttributes;
    /** The mj-body root node */
    body: EmailNode;
}

export declare const EmailEditor: DefineComponent<__VLS_Props, {
getDocument: () => EmailDocument;
setDocument: (doc: EmailDocument) => void;
getMjml: () => string;
getHtml: () => string;
getDesignJson: () => EmailDesignJson;
undo: () => void;
redo: () => void;
canUndo: () => boolean;
canRedo: () => boolean;
selectNode: (nodeId: NodeId) => void;
getSelectedNode: () => EmailNode | null;
clearSelection: () => void;
deleteNode: (nodeId: NodeId) => void;
duplicateNode: (nodeId: NodeId) => NodeId | null;
insertBlock: (block: BlockDefinition, parentId: NodeId, index?: number) => NodeId | null;
updateNodeAttribute: (nodeId: NodeId, key: string, value: string) => void;
loadTemplate: (template: EmailDocument) => void;
on: <K extends keyof EditorEventMap>(event: K, handler: (payload: EditorEventMap[K]) => void) => void;
off: <K extends keyof EditorEventMap>(event: K, handler: (payload: EditorEventMap[K]) => void) => void;
}, {}, {}, {}, ComponentOptionsMixin, ComponentOptionsMixin, {
"update:modelValue": (value: string) => any;
"update:compiledHtml": (html: string) => any;
"update:designJson": (data: Record<string, unknown>) => any;
}, string, PublicProps, Readonly<__VLS_Props> & Readonly<{
"onUpdate:modelValue"?: ((value: string) => any) | undefined;
"onUpdate:compiledHtml"?: ((html: string) => any) | undefined;
"onUpdate:designJson"?: ((data: Record<string, unknown>) => any) | undefined;
}>, {
label: string;
required: boolean;
mergeTags: MergeTag[];
aiProvider: AiProvider;
onImageUpload: ImageUploadHandler;
onBrowseAssets: BrowseAssetsHandler;
theme: Partial<ThemeConfig>;
designJson: Record<string, unknown> | null;
variables: string[];
plugins: Plugin_2[];
}, {}, {}, {}, string, ComponentProvideOptions, false, {}, HTMLDivElement>;

export declare interface EmailEditorAPI {
    getDocument: () => EmailDocument;
    setDocument: (doc: EmailDocument) => void;
    getMjml: () => string;
    getHtml: () => string;
    getDesignJson: () => EmailDesignJson;
    undo: () => void;
    redo: () => void;
    canUndo: () => boolean;
    canRedo: () => boolean;
    selectNode: (nodeId: NodeId) => void;
    getSelectedNode: () => EmailNode | null;
    clearSelection: () => void;
    deleteNode: (nodeId: NodeId) => void;
    duplicateNode: (nodeId: NodeId) => NodeId | null;
    insertBlock: (block: BlockDefinition, parentId: NodeId, index?: number) => NodeId | null;
    updateNodeAttribute: (nodeId: NodeId, key: string, value: string) => void;
    loadTemplate: (template: EmailDocument) => void;
    on: <K extends keyof EditorEventMap>(event: K, handler: (payload: EditorEventMap[K]) => void) => void;
    off: <K extends keyof EditorEventMap>(event: K, handler: (payload: EditorEventMap[K]) => void) => void;
}

export declare interface EmailHeadAttributes {
    /** <mj-attributes> default styles per tag */
    defaultStyles: Record<string, Record<string, string>>;
    /** <mj-font> declarations */
    fonts: Array<{
        name: string;
        href: string;
    }>;
    /** <mj-preview> text */
    previewText: string;
}

export declare interface EmailNode {
    id: NodeId;
    type: EmailNodeType;
    /** MJML attributes as string key-value pairs */
    attributes: Record<string, string>;
    /** Child nodes (sections in body, columns in section, etc.) */
    children: EmailNode[];
    /** Inner HTML content — only for mj-text and mj-button */
    htmlContent?: string;
    /** Optional conditional display rule */
    condition?: ConditionalRule;
}

export declare type EmailNodeType = 'mj-body' | 'mj-section' | 'mj-column' | 'mj-text' | 'mj-image' | 'mj-button' | 'mj-divider' | 'mj-spacer' | 'mj-social' | 'mj-social-element' | 'mj-hero' | 'mj-raw' | 'mj-wrapper';

export declare const ESP_PRESETS: Record<string, EspPreset>;

export declare interface EspExportOptions {
    /** Map of generic variable names to ESP-specific tag formats */
    mergeTags?: Record<string, string>;
    /** Strip editor-internal CSS classes (ebb-node-*) from output */
    stripEditorClasses?: boolean;
    /** Add ESP-specific meta tags or wrapper HTML */
    wrapHtml?: (html: string) => string;
}

export declare interface EspExportResult {
    /** Final HTML ready for the ESP */
    html: string;
    /** MJML source (useful for debugging) */
    mjml: string;
    /** Any compilation errors */
    errors: Array<{
        line: number;
        message: string;
    }>;
}

export declare interface EspPreset {
    /** ESP identifier */
    id: string;
    /** Display name */
    name: string;
    /** Transform a generic merge tag variable to ESP format */
    transformMergeTag: (variable: string) => string;
    /** Apply ESP-specific post-processing to the HTML */
    postProcess?: (html: string) => string;
}

export declare function exportForAwsSes(document: EmailDocument, options?: EspExportOptions): Promise<EspExportResult>;

export declare function exportForBrevo(document: EmailDocument, options?: EspExportOptions): Promise<EspExportResult>;

/**
 * Export an email document for a specific ESP.
 *
 * @param document - The email document to export
 * @param preset - An EspPreset object or a string key from ESP_PRESETS
 * @param options - Additional export options
 */
export declare function exportForEsp(document: EmailDocument, preset: EspPreset | string, options?: EspExportOptions): Promise<EspExportResult>;

export declare function exportForMailchimp(document: EmailDocument, options?: EspExportOptions): Promise<EspExportResult>;

export declare function exportForPostmark(document: EmailDocument, options?: EspExportOptions): Promise<EspExportResult>;

export declare function exportForResend(document: EmailDocument, options?: EspExportOptions): Promise<EspExportResult>;

export declare function exportForSendGrid(document: EmailDocument, options?: EspExportOptions): Promise<EspExportResult>;

/** Find a node by ID in the tree. Returns null if not found. */
export declare function findNode(root: EmailNode, nodeId: NodeId): EmailNode | null;

/** Find the parent of a node by ID. Returns null if not found or if nodeId is root. */
export declare function findParent(root: EmailNode, nodeId: NodeId): EmailNode | null;

export declare const FR_LABELS: EditorLabels;

export declare type ImageUploadHandler = (file: File) => Promise<ImageUploadResult>;

export declare interface ImageUploadResult {
    /** The URL of the uploaded image */
    url: string;
}

/** Type guard for detecting new editor format vs old GrapesJS */
export declare function isNewEditorJson(data: unknown): data is EmailDesignJson;

export declare const MAILCHIMP_PRESET: EspPreset;

export declare interface MergeTag {
    /** Display name, e.g. "First Name" */
    name: string;
    /** Template value inserted into HTML, e.g. "{{first_name}}" */
    value: string;
    /** Optional category for grouping, e.g. "Contact" */
    category?: string;
}

export declare const MergeTagExtension: Node_2<MergeTagOptions, any>;

declare interface MergeTagOptions {
    HTMLAttributes: Record<string, unknown>;
}

export declare interface MjmlCompilationResult {
    html: string;
    errors: MjmlError[];
}

/**
 * MJML compiler — lazy-loads mjml-browser and compiles MJML to HTML.
 */
declare interface MjmlError {
    line: number;
    message: string;
    tagName?: string;
    formattedMessage?: string;
}

export declare function mjmlToDocument(mjmlSource: string): EmailDocument;

/** Move a node to a new parent at a specific index. */
export declare function moveNode(root: EmailNode, nodeId: NodeId, newParentId: NodeId, newIndex: number): boolean;

/** Unique identifier for each node in the document tree (nanoid 8 chars) */
export declare type NodeId = string;

/**
 * Parse an AI response string into a validated EmailDocument.
 * Tries multiple extraction strategies and regenerates all node IDs.
 */
export declare function parseAiTemplateResponse(raw: string): EmailDocument;

declare type Plugin_2 = (context: PluginContext) => void | Promise<void>;
export { Plugin_2 as Plugin }

export declare interface PluginContext {
    registerBlock: (block: BlockDefinition) => void;
    registerBlockCategory: (category: BlockCategoryDefinition) => void;
    registerPropertyEditor: (type: string, component: Component) => void;
    registerToolbarAction: (action: ToolbarAction) => void;
    registerSidebarPanel: (panel: SidebarPanel) => void;
    on: <K extends keyof EditorEventMap>(event: K, handler: (payload: EditorEventMap[K]) => void) => void;
    off: <K extends keyof EditorEventMap>(event: K, handler: (payload: EditorEventMap[K]) => void) => void;
    labels: Ref<EditorLabels>;
}

export declare const POSTMARK_PRESET: EspPreset;

declare interface PropertyDefinition_2 {
    /** The MJML attribute name */
    key: string;
    /** Display label (i18n key) */
    label: string;
    type: PropertyType;
    defaultValue?: string;
    /** For 'select' type */
    options?: Array<{
        label: string;
        value: string;
    }>;
    /** For 'number' type */
    min?: number;
    max?: number;
    step?: number;
    unit?: string;
    /** Group heading in the panel */
    group: string;
}
export { PropertyDefinition_2 as PropertyDefinition }

export declare type PropertyType = 'text' | 'number' | 'color' | 'select' | 'padding' | 'alignment' | 'url' | 'image' | 'toggle';

/** Remove a node from the tree by ID. Returns true if removed. */
export declare function removeNode(root: EmailNode, nodeId: NodeId): boolean;

export declare const RESEND_PRESET: EspPreset;

/** Node types that are self-closing (no children, no htmlContent) */
export declare const SELF_CLOSING_NODE_TYPES: EmailNodeType[];

export declare const SENDGRID_PRESET: EspPreset;

export declare interface SidebarPanel {
    id: string;
    label: string;
    icon: string;
    component: Component;
    order?: number;
}

export declare const STARTER_TEMPLATES: StarterTemplate[];

export declare interface StarterTemplate {
    id: string;
    label: string;
    description: string;
    icon: string;
    /** Color accent for the template card */
    color: string;
    /** Template category for filtering */
    category: TemplateCategory;
    /** Search/filter tags */
    tags: string[];
    factory: () => EmailDocument;
}

/** All static blocks (layout + content + composite) */
export declare const STATIC_BLOCKS: BlockDefinition[];

declare type TemplateCategory = 'marketing' | 'transactionnel' | 'engagement' | 'evenement' | 'industrie';

export declare interface ThemeConfig {
    primaryColor?: string;
    primaryHover?: string;
    primaryActive?: string;
    borderColor?: string;
    borderColorHover?: string;
    backgroundColor?: string;
    backgroundHover?: string;
    backgroundActive?: string;
    textPrimary?: string;
    textSecondary?: string;
    textMuted?: string;
    canvasBg?: string;
    canvasBorder?: string;
    selectionColor?: string;
    hoverColor?: string;
    dropIndicatorColor?: string;
    sidebarBg?: string;
    sidebarBorder?: string;
    panelHeaderBg?: string;
    toolbarBg?: string;
    toolbarBorder?: string;
    successColor?: string;
    warningColor?: string;
    errorColor?: string;
    fontFamily?: string;
    fontSize?: string;
    borderRadius?: string;
}

export declare interface ToolbarAction {
    id: string;
    label: string;
    icon: string;
    handler: () => void;
    position?: 'left' | 'right';
    order?: number;
}

export { }


declare module '@tiptap/core' {
    interface Commands<ReturnType> {
        mergeTag: {
            insertMergeTag: (attrs: {
                label: string;
                value: string;
            }) => ReturnType;
        };
    }
}
