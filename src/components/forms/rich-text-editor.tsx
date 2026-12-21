"use client";

import { EditorContent, Extension, Mark, Node as EditorNode, useEditor, type Editor } from "@tiptap/react";
import StarterKit from "@tiptap/starter-kit";
import { useEffect, useRef, useState } from "react";
import {
  AlignCenter,
  AlignLeft,
  AlignRight,
  Bold,
  ChevronDown,
  Heading,
  Heading1,
  Heading2,
  Heading3,
  ImagePlus,
  Italic,
  Link2,
  List,
  ListOrdered,
  LoaderCircle,
  Palette,
  Pilcrow,
  Quote,
  Redo2,
  Underline,
  Undo2,
  type LucideIcon,
} from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";

interface RichTextEditorProps {
  label: string;
  id?: string;
  lang?: string;
  value: string;
  onChange: (html: string) => void;
  compact?: boolean;
  variant?: "full" | "inline";
  placeholders?: string[];
  onUploadImage?: (file: File) => Promise<string>;
  invalid?: boolean;
}

interface Tool {
  label: string;
  icon: LucideIcon;
  active?: (editor: Editor) => boolean;
  run: (editor: Editor) => void;
}

const ALIGNMENTS = ["left", "center", "right"];

const alignmentOf = (editor: Editor) => ALIGNMENTS.find((align) => editor.isActive({ textAlign: align })) ?? "left";

const alignTool = (label: string, icon: LucideIcon, textAlign: string): Tool => ({
  label,
  icon,
  active: (editor) => alignmentOf(editor) === textAlign,
  run: (editor) =>
    editor.chain().focus().updateAttributes("paragraph", { textAlign }).updateAttributes("heading", { textAlign }).run(),
});

const toolGroups: Tool[][] = [
  [
    {
      label: "Bold",
      icon: Bold,
      active: (editor) => editor.isActive("bold"),
      run: (editor) => editor.chain().focus().toggleBold().run(),
    },
    {
      label: "Italic",
      icon: Italic,
      active: (editor) => editor.isActive("italic"),
      run: (editor) => editor.chain().focus().toggleItalic().run(),
    },
    {
      label: "Underline",
      icon: Underline,
      active: (editor) => editor.isActive("underline"),
      run: (editor) => editor.chain().focus().toggleUnderline().run(),
    },
  ],
  [
    alignTool("Align left", AlignLeft, "left"),
    alignTool("Align center", AlignCenter, "center"),
    alignTool("Align right", AlignRight, "right"),
  ],
  [
    {
      label: "Bullet list",
      icon: List,
      active: (editor) => editor.isActive("bulletList"),
      run: (editor) => editor.chain().focus().toggleBulletList().run(),
    },
    {
      label: "Numbered list",
      icon: ListOrdered,
      active: (editor) => editor.isActive("orderedList"),
      run: (editor) => editor.chain().focus().toggleOrderedList().run(),
    },
    {
      label: "Quote",
      icon: Quote,
      active: (editor) => editor.isActive("blockquote"),
      run: (editor) => editor.chain().focus().toggleBlockquote().run(),
    },
    {
      label: "Link",
      icon: Link2,
      active: (editor) => editor.isActive("link"),
      run: (editor) => {
        if (editor.isActive("link")) {
          editor.chain().focus().unsetLink().run();
          return;
        }
        const href = window.prompt("Link address (https://…)");
        if (href) editor.chain().focus().extendMarkRange("link").setLink({ href }).run();
      },
    },
  ],
  [
    { label: "Undo", icon: Undo2, run: (editor) => editor.chain().focus().undo().run() },
    { label: "Redo", icon: Redo2, run: (editor) => editor.chain().focus().redo().run() },
  ],
];

const inlineToolGroups = toolGroups.map((group) => group.filter((tool) => !["Quote", "Link"].includes(tool.label)));

type HeadingLevel = 1 | 2 | 3;

const HEADINGS: Record<HeadingLevel, { icon: LucideIcon; className: string }> = {
  1: { icon: Heading1, className: "text-xl font-bold" },
  2: { icon: Heading2, className: "text-lg font-bold" },
  3: { icon: Heading3, className: "text-base font-semibold" },
};

const FULL_LEVELS: HeadingLevel[] = [2, 3];
const INLINE_LEVELS: HeadingLevel[] = [1, 2, 3];

function HeadingMenu({ editor, levels }: { editor: Editor | null; levels: HeadingLevel[] }) {
  const [open, setOpen] = useState(false);
  const root = useRef<HTMLDivElement>(null);
  const current = levels.find((level) => editor?.isActive("heading", { level }));
  const Icon = current ? HEADINGS[current].icon : Heading;

  useEffect(() => {
    if (!open) return;
    const close = (event: MouseEvent) => {
      if (!root.current?.contains(event.target as Node)) setOpen(false);
    };
    document.addEventListener("mousedown", close);
    return () => document.removeEventListener("mousedown", close);
  }, [open]);

  const options = [
    ...levels.map((level) => ({
      key: `H${level}`,
      label: `Heading ${level}`,
      icon: HEADINGS[level].icon,
      className: HEADINGS[level].className,
      selected: current === level,
      run: (target: Editor) => target.chain().focus().setHeading({ level }).run(),
    })),
    {
      key: "P",
      label: "Paragraph",
      icon: Pilcrow,
      className: "text-sm",
      selected: !current,
      run: (target: Editor) => target.chain().focus().setParagraph().run(),
    },
  ];

  return (
    <div
      ref={root}
      className="relative border-r border-slate-200 pr-1"
      onKeyDown={(event) => event.key === "Escape" && setOpen(false)}
    >
      <button
        type="button"
        title="Heading"
        aria-label="Heading"
        aria-haspopup="menu"
        aria-expanded={open}
        disabled={!editor}
        onClick={() => setOpen(!open)}
        className={cn(
          "flex h-9 items-center justify-center gap-0.5 rounded-md px-2 text-slate-600 hover:bg-slate-200 hover:text-slate-900 disabled:opacity-50",
          (open || current) && "bg-brand-100 text-brand-700",
        )}
      >
        <Icon className="h-4 w-4" />
        <ChevronDown className="h-3 w-3" />
      </button>
      {editor && open ? (
        <div role="menu" className="absolute left-0 top-full z-20 mt-1 w-44 rounded-md border border-slate-200 bg-white p-1 shadow-lg">
          {options.map(({ key, label, icon: OptionIcon, className, selected, run }) => (
            <button
              key={key}
              type="button"
              role="menuitemradio"
              aria-checked={selected}
              onClick={() => {
                run(editor);
                setOpen(false);
              }}
              className={cn(
                "flex w-full items-center gap-2.5 rounded px-2.5 py-1 text-left text-slate-700 hover:bg-slate-100",
                selected && "bg-brand-100 text-brand-700",
              )}
            >
              <OptionIcon className="h-4 w-4 shrink-0" />
              <span className={className}>{label}</span>
            </button>
          ))}
        </div>
      ) : null}
    </div>
  );
}

const BLACK = { name: "Black", value: "#000000" };

const TEXT_COLORS = [
  { name: "Grey", value: "#64748b" },
  { name: "Red", value: "#dc2626" },
  { name: "Orange", value: "#ea580c" },
  { name: "Green", value: "#16a34a" },
  { name: "Teal", value: "#0d9488" },
  { name: "Blue", value: "#2563eb" },
  { name: "Purple", value: "#7c3aed" },
  { name: "Pink", value: "#db2777" },
];

const TextColor = Mark.create({
  name: "textColor",
  addAttributes() {
    return {
      color: {
        default: null,
        parseHTML: (element) => element.style.color || null,
        renderHTML: ({ color }) => (color ? { style: `color: ${color}` } : {}),
      },
    };
  },
  parseHTML() {
    return [{ tag: "span", getAttrs: (element) => (element.style.color ? null : false) }];
  },
  renderHTML({ HTMLAttributes }) {
    return ["span", HTMLAttributes, 0];
  },
});

const TextAlign = Extension.create({
  name: "textAlign",
  addGlobalAttributes() {
    return [
      {
        types: ["heading", "paragraph"],
        attributes: {
          textAlign: {
            default: null,
            parseHTML: (element) => (ALIGNMENTS.includes(element.style.textAlign) ? element.style.textAlign : null),
            renderHTML: ({ textAlign }) => (textAlign ? { style: `text-align: ${textAlign}` } : {}),
          },
        },
      },
    ];
  },
});

const Picture = EditorNode.create({
  name: "picture",
  group: "inline",
  inline: true,
  draggable: true,
  addAttributes() {
    return { src: { default: null }, alt: { default: "" } };
  },
  parseHTML() {
    return [{ tag: 'img[src^="/storage/"]' }];
  },
  renderHTML({ HTMLAttributes }) {
    return ["img", HTMLAttributes];
  },
});

const fullExtensions = [StarterKit.configure({ heading: { levels: FULL_LEVELS }, strike: false, link: { openOnClick: false } }), TextColor, TextAlign];

const articleExtensions = [...fullExtensions, Picture];

const inlineExtensions = [
  StarterKit.configure({
    heading: { levels: INLINE_LEVELS },
    strike: false,
    blockquote: false,
    codeBlock: false,
    code: false,
    horizontalRule: false,
    link: false,
  }),
  TextColor,
  TextAlign,
];

function insertPlaceholder(editor: Editor, token: string) {
  const ownLine = ["{signature}", "{barcode}", "{qrcode}"].includes(token);
  const align = token === "{signature}" ? "right" : alignmentOf(editor);
  editor.chain().focus().insertContent(ownLine ? `<p style="text-align: ${align}">${token}</p>` : token).run();
}

const htmlOf = (editor: Editor) => (editor.isEmpty ? "" : editor.getHTML());

export function RichTextEditor({ label, id, lang, value, onChange, compact = false, variant = "full", placeholders, onUploadImage, invalid = false }: RichTextEditorProps) {
  const inline = variant === "inline";
  const [showColors, setShowColors] = useState(false);
  const [uploading, setUploading] = useState(false);
  const picker = useRef<HTMLInputElement>(null);
  const editor = useEditor({
    extensions: inline ? inlineExtensions : onUploadImage ? articleExtensions : fullExtensions,
    shouldRerenderOnTransaction: true,
    content: value,
    immediatelyRender: false,
    editorProps: { attributes: { class: "article-body", "aria-label": label, ...(id ? { id } : {}), ...(lang ? { lang } : {}) } },
    onUpdate: ({ editor: current }) => onChange(htmlOf(current)),
  });

  useEffect(() => {
    if (editor && value !== htmlOf(editor)) editor.commands.setContent(value, { emitUpdate: false });
  }, [editor, value]);

  async function addImage(file: File) {
    if (!editor || !onUploadImage) return;
    setUploading(true);
    try {
      const src = await onUploadImage(file);
      const alt = window.prompt("Describe this picture for people who cannot see it (optional)")?.trim() ?? "";
      editor.chain().focus().insertContent({ type: "picture", attrs: { src, alt } }).run();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "The picture could not be uploaded.");
    } finally {
      setUploading(false);
    }
  }

  const color: string | null = editor?.getAttributes("textColor").color ?? null;

  return (
    <div
      className={cn(
        "rich-editor overflow-hidden rounded-md border bg-white",
        compact && "rich-editor-compact",
        inline && "rich-editor-inline",
        invalid ? "border-rose-400" : "border-slate-200",
      )}
    >
      <div className="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50 p-2">
        <HeadingMenu editor={editor} levels={inline ? INLINE_LEVELS : FULL_LEVELS} />
        {(inline ? inlineToolGroups : toolGroups).map((group, index) => (
          <div
            key={index}
            className="flex items-center gap-1 border-r border-slate-200 pr-1 last:border-r-0"
          >
            {group.map(({ label, icon: Icon, active, run }) => (
              <button
                key={label}
                type="button"
                title={label}
                aria-label={label}
                aria-pressed={editor && active ? active(editor) : undefined}
                disabled={!editor}
                onClick={() => editor && run(editor)}
                className={cn(
                  "flex h-9 w-9 items-center justify-center rounded-md text-slate-600 hover:bg-slate-200 hover:text-slate-900 disabled:opacity-50",
                  editor && active?.(editor) && "bg-brand-100 text-brand-700",
                )}
              >
                <Icon className="h-4 w-4" />
              </button>
            ))}
          </div>
        ))}
        <button
          type="button"
          title="Text color"
          aria-label="Text color"
          aria-expanded={showColors}
          disabled={!editor}
          onClick={() => setShowColors(!showColors)}
          className={cn(
            "flex h-9 w-9 flex-col items-center justify-center gap-0.5 rounded-md text-slate-600 hover:bg-slate-200 hover:text-slate-900 disabled:opacity-50",
            showColors && "bg-brand-100 text-brand-700",
          )}
        >
          <Palette className="h-4 w-4" />
          <span className="h-1 w-4 rounded-full bg-slate-400" style={color ? { backgroundColor: color } : undefined} />
        </button>
        {onUploadImage ? (
          <>
            <button
              type="button"
              title="Add image"
              aria-label="Add image"
              disabled={!editor || uploading}
              onClick={() => picker.current?.click()}
              className="flex h-9 w-9 items-center justify-center rounded-md text-slate-600 hover:bg-slate-200 hover:text-slate-900 disabled:opacity-50"
            >
              {uploading ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <ImagePlus className="h-4 w-4" />}
            </button>
            <input
              ref={picker}
              type="file"
              accept="image/jpeg,image/png,image/webp"
              className="hidden"
              onChange={(event) => {
                const file = event.target.files?.[0];
                event.target.value = "";
                if (file) void addImage(file);
              }}
            />
          </>
        ) : null}
      </div>
      {editor && showColors ? (
        <div className="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2">
          {(inline ? [BLACK, ...TEXT_COLORS] : TEXT_COLORS).map(({ name, value: swatch }) => (
            <button
              key={swatch}
              type="button"
              title={name}
              aria-label={name}
              onClick={() => editor.chain().focus().setMark("textColor", { color: swatch }).run()}
              className="h-6 w-6 rounded-full ring-1 ring-slate-300 ring-offset-2 hover:ring-slate-500"
              style={{ backgroundColor: swatch }}
            />
          ))}
          <label className="flex h-7 cursor-pointer items-center gap-1.5 rounded-md px-2 text-xs text-slate-600 hover:bg-slate-200">
            <input
              type="color"
              defaultValue="#2563eb"
              onChange={(event) => editor.chain().setMark("textColor", { color: event.target.value }).run()}
              className="h-5 w-5 cursor-pointer border-0 bg-transparent p-0"
            />
            Custom
          </label>
          <button
            type="button"
            onClick={() => editor.chain().focus().extendMarkRange("textColor").unsetMark("textColor").run()}
            className="h-7 rounded-md px-2 text-xs text-slate-600 hover:bg-slate-200"
          >
            Remove color
          </button>
        </div>
      ) : null}
      <EditorContent editor={editor} />
      {editor && placeholders ? (
        <div className="flex flex-wrap items-center gap-1.5 border-t border-slate-200 bg-slate-50 p-2 text-xs">
          <span className="text-slate-500">Insert:</span>
          {placeholders.map((token) => (
            <button
              key={token}
              type="button"
              onClick={() => insertPlaceholder(editor, token)}
              className="rounded-full bg-blue-50 px-2 py-0.5 text-brand-700 hover:bg-blue-100"
            >
              {token}
            </button>
          ))}
        </div>
      ) : null}
    </div>
  );
}
