import { defineComponent as F, inject as S, ref as A, computed as R, openBlock as c, createElementBlock as g, withModifiers as $, createElementVNode as a, normalizeClass as p, createVNode as r, createCommentVNode as h, Fragment as w, renderList as N, toDisplayString as y, createTextVNode as M, withDirectives as Y, withKeys as j, vModelText as G, markRaw as W, watch as q, nextTick as J, onBeforeUnmount as Q, normalizeStyle as V, unref as E, createBlock as X } from "vue";
import { T as Z, i as ee, a as te, c as ne, d as ie, e as ae, u as le, E as re } from "./tiptap-gdUcLDLI.js";
import { a as oe, D as se, b as O, _ as o, M as be } from "./index-7w9MGqVi.js";
const ue = ["aria-pressed", "title", "aria-label"], de = ["aria-pressed", "title", "aria-label"], ce = ["aria-pressed", "title", "aria-label"], me = ["aria-pressed", "title", "aria-label"], ge = ["title", "aria-label"], _e = ["title", "aria-label"], ve = ["aria-pressed", "title", "aria-label"], fe = ["aria-pressed", "title", "aria-label"], pe = ["aria-pressed", "title", "aria-label"], ke = ["title"], xe = ["aria-label"], he = { class: "ebb-inline-toolbar__merge-wrap" }, ye = ["title", "aria-label", "aria-expanded"], Te = {
  key: 0,
  class: "ebb-merge-menu__category"
}, Ae = ["onClick"], Ce = { class: "ebb-merge-menu__name" }, we = { class: "ebb-merge-menu__value" }, Me = { class: "ebb-inline-toolbar__ai-wrap" }, ze = ["title", "aria-label", "disabled"], $e = {
  key: 0,
  class: "ebb-ai-menu__prompt"
}, Ee = ["placeholder"], Le = ["disabled"], Pe = /* @__PURE__ */ F({
  __name: "InlineToolbar",
  props: {
    editor: {},
    mergeTags: {}
  },
  setup(m) {
    const t = m, L = S(oe, se), s = S(O, void 0), k = A(!1), v = A(!1), _ = A(!1), T = A(!1), d = A(""), P = R(() => !!(s != null && s.aiProvider)), z = R(() => {
      const l = t.mergeTags ?? [];
      if (l.length === 0) return [];
      const e = /* @__PURE__ */ new Map();
      for (const n of l) {
        const u = n.category || "";
        e.has(u) || e.set(u, []), e.get(u).push(n);
      }
      return Array.from(e.entries()).map(([n, u]) => ({ category: n, items: u }));
    });
    function B(l) {
      t.editor && (t.editor.chain().focus().insertMergeTag({ label: l.name, value: l.value }).run(), k.value = !1);
    }
    function f() {
      k.value = !k.value, v.value = !1;
    }
    function U() {
      v.value = !v.value, k.value = !1, T.value = !1;
    }
    async function C(l) {
      if (!t.editor || !(s != null && s.aiProvider) || _.value) return;
      if (l === "generate") {
        T.value = !0;
        return;
      }
      const e = t.editor.state.doc.textBetween(
        t.editor.state.selection.from,
        t.editor.state.selection.to,
        " "
      ) || t.editor.getText();
      if (e.trim()) {
        _.value = !0, v.value = !1;
        try {
          const n = {
            improve: "Improve this text. Make it clearer and more engaging.",
            shorten: "Make this text shorter and more concise.",
            expand: "Expand this text with more detail.",
            translate: "Translate this text to English if it's in another language, or to French if it's in English."
          };
          let u;
          if (s.aiProvider.improveText ? u = await s.aiProvider.improveText(e, n[l]) : u = await s.aiProvider.generateText(n[l] + `

Text: ` + e), u && t.editor) {
            const { from: I, to: K } = t.editor.state.selection;
            I !== K ? t.editor.chain().focus().deleteRange({ from: I, to: K }).insertContent(u).run() : t.editor.chain().focus().setContent(u).run();
          }
        } catch {
        } finally {
          _.value = !1;
        }
      }
    }
    async function D() {
      if (!(!t.editor || !(s != null && s.aiProvider) || !d.value.trim() || _.value)) {
        _.value = !0, T.value = !1, v.value = !1;
        try {
          const l = t.editor.getText(), e = await s.aiProvider.generateText(d.value, l);
          e && t.editor && t.editor.chain().focus().insertContent(e).run();
        } catch {
        } finally {
          _.value = !1, d.value = "";
        }
      }
    }
    function i(l) {
      return L[l] ?? l;
    }
    function x(l) {
      if (t.editor)
        switch (l) {
          case "bold":
            t.editor.chain().focus().toggleBold().run();
            break;
          case "italic":
            t.editor.chain().focus().toggleItalic().run();
            break;
          case "underline":
            t.editor.chain().focus().toggleUnderline().run();
            break;
          case "strike":
            t.editor.chain().focus().toggleStrike().run();
            break;
          case "link": {
            const e = t.editor.getAttributes("link").href, n = prompt(i("link_url_prompt"), e || "https://");
            if (n === null) return;
            n === "" ? t.editor.chain().focus().unsetLink().run() : t.editor.chain().focus().extendMarkRange("link").setLink({ href: n }).run();
            break;
          }
          case "unlink":
            t.editor.chain().focus().unsetLink().run();
            break;
          case "align-left":
            t.editor.chain().focus().setTextAlign("left").run();
            break;
          case "align-center":
            t.editor.chain().focus().setTextAlign("center").run();
            break;
          case "align-right":
            t.editor.chain().focus().setTextAlign("right").run();
            break;
        }
    }
    function H(l) {
      const e = l.target;
      t.editor && t.editor.chain().focus().setColor(e.value).run();
    }
    function b(l, e) {
      return t.editor ? t.editor.isActive(l, e) : !1;
    }
    return (l, e) => m.editor ? (c(), g("div", {
      key: 0,
      class: "ebb-inline-toolbar",
      role: "toolbar",
      "aria-label": "Text formatting",
      onMousedown: e[18] || (e[18] = $(() => {
      }, ["prevent"]))
    }, [
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("bold") }]),
        "aria-pressed": b("bold"),
        title: i("bold"),
        "aria-label": i("bold"),
        onClick: e[0] || (e[0] = (n) => x("bold"))
      }, [
        r(o, {
          name: "Bold",
          size: 14
        })
      ], 10, ue),
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("italic") }]),
        "aria-pressed": b("italic"),
        title: i("italic"),
        "aria-label": i("italic"),
        onClick: e[1] || (e[1] = (n) => x("italic"))
      }, [
        r(o, {
          name: "Italic",
          size: 14
        })
      ], 10, de),
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("underline") }]),
        "aria-pressed": b("underline"),
        title: i("underline"),
        "aria-label": i("underline"),
        onClick: e[2] || (e[2] = (n) => x("underline"))
      }, [
        r(o, {
          name: "Underline",
          size: 14
        })
      ], 10, ce),
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("strike") }]),
        "aria-pressed": b("strike"),
        title: i("strikethrough"),
        "aria-label": i("strikethrough"),
        onClick: e[3] || (e[3] = (n) => x("strike"))
      }, [
        r(o, {
          name: "Strikethrough",
          size: 14
        })
      ], 10, me),
      e[21] || (e[21] = a("span", { class: "ebb-inline-toolbar__sep" }, null, -1)),
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("link") }]),
        title: i("link"),
        "aria-label": i("link"),
        onClick: e[4] || (e[4] = (n) => x("link"))
      }, [
        r(o, {
          name: "Link",
          size: 14
        })
      ], 10, ge),
      b("link") ? (c(), g("button", {
        key: 0,
        class: "ebb-inline-toolbar__btn",
        title: i("unlink"),
        "aria-label": i("unlink"),
        onClick: e[5] || (e[5] = (n) => x("unlink"))
      }, [
        r(o, {
          name: "Unlink",
          size: 14
        })
      ], 8, _e)) : h("", !0),
      e[22] || (e[22] = a("span", { class: "ebb-inline-toolbar__sep" }, null, -1)),
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("textAlign", { textAlign: "left" }) }]),
        "aria-pressed": b("textAlign", { textAlign: "left" }),
        title: i("align_text_left"),
        "aria-label": i("align_text_left"),
        onClick: e[6] || (e[6] = (n) => x("align-left"))
      }, [
        r(o, {
          name: "AlignLeft",
          size: 14
        })
      ], 10, ve),
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("textAlign", { textAlign: "center" }) }]),
        "aria-pressed": b("textAlign", { textAlign: "center" }),
        title: i("align_text_center"),
        "aria-label": i("align_text_center"),
        onClick: e[7] || (e[7] = (n) => x("align-center"))
      }, [
        r(o, {
          name: "AlignCenter",
          size: 14
        })
      ], 10, fe),
      a("button", {
        class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": b("textAlign", { textAlign: "right" }) }]),
        "aria-pressed": b("textAlign", { textAlign: "right" }),
        title: i("align_text_right"),
        "aria-label": i("align_text_right"),
        onClick: e[8] || (e[8] = (n) => x("align-right"))
      }, [
        r(o, {
          name: "AlignRight",
          size: 14
        })
      ], 10, pe),
      e[23] || (e[23] = a("span", { class: "ebb-inline-toolbar__sep" }, null, -1)),
      a("label", {
        class: "ebb-inline-toolbar__color",
        title: i("text_color_label")
      }, [
        r(o, {
          name: "Palette",
          size: 14
        }),
        a("input", {
          type: "color",
          "aria-label": i("text_color_label"),
          onInput: H
        }, null, 40, xe)
      ], 8, ke),
      m.mergeTags && m.mergeTags.length > 0 ? (c(), g(w, { key: 1 }, [
        e[19] || (e[19] = a("span", { class: "ebb-inline-toolbar__sep" }, null, -1)),
        a("div", he, [
          a("button", {
            class: p(["ebb-inline-toolbar__btn", { "ebb-inline-toolbar__btn--active": k.value }]),
            title: i("insert_merge_tag"),
            "aria-label": i("insert_merge_tag"),
            "aria-expanded": k.value,
            "aria-haspopup": "true",
            onClick: f
          }, [
            r(o, {
              name: "Tags",
              size: 14
            })
          ], 10, ye),
          k.value ? (c(), g("div", {
            key: 0,
            class: "ebb-merge-menu",
            role: "menu",
            onMousedown: e[9] || (e[9] = $(() => {
            }, ["prevent"]))
          }, [
            (c(!0), g(w, null, N(z.value, (n) => (c(), g(w, {
              key: n.category
            }, [
              n.category ? (c(), g("div", Te, y(n.category), 1)) : h("", !0),
              (c(!0), g(w, null, N(n.items, (u) => (c(), g("button", {
                key: u.value,
                class: "ebb-merge-menu__item",
                role: "menuitem",
                onClick: (I) => B(u)
              }, [
                a("span", Ce, y(u.name), 1),
                a("span", we, y(u.value), 1)
              ], 8, Ae))), 128))
            ], 64))), 128))
          ], 32)) : h("", !0)
        ])
      ], 64)) : h("", !0),
      P.value ? (c(), g(w, { key: 2 }, [
        e[20] || (e[20] = a("span", { class: "ebb-inline-toolbar__sep" }, null, -1)),
        a("div", Me, [
          a("button", {
            class: p(["ebb-inline-toolbar__btn ebb-inline-toolbar__btn--ai", { "ebb-inline-toolbar__btn--active": v.value, "ebb-inline-toolbar__btn--loading": _.value }]),
            title: i("ai_generate"),
            "aria-label": i("ai_generate"),
            disabled: _.value,
            onClick: U
          }, [
            r(o, {
              name: _.value ? "Loader2" : "Sparkles",
              size: 14
            }, null, 8, ["name"])
          ], 10, ze),
          v.value && !_.value ? (c(), g("div", {
            key: 0,
            class: "ebb-ai-menu",
            role: "menu",
            onMousedown: e[17] || (e[17] = $(() => {
            }, ["prevent"]))
          }, [
            a("button", {
              class: "ebb-ai-menu__item",
              role: "menuitem",
              onClick: e[10] || (e[10] = (n) => C("generate"))
            }, [
              r(o, {
                name: "Sparkles",
                size: 12
              }),
              M(" " + y(i("ai_generate")), 1)
            ]),
            a("button", {
              class: "ebb-ai-menu__item",
              role: "menuitem",
              onClick: e[11] || (e[11] = (n) => C("improve"))
            }, [
              r(o, {
                name: "Wand2",
                size: 12
              }),
              M(" " + y(i("ai_improve")), 1)
            ]),
            a("button", {
              class: "ebb-ai-menu__item",
              role: "menuitem",
              onClick: e[12] || (e[12] = (n) => C("shorten"))
            }, [
              r(o, {
                name: "Minimize2",
                size: 12
              }),
              M(" " + y(i("ai_shorten")), 1)
            ]),
            a("button", {
              class: "ebb-ai-menu__item",
              role: "menuitem",
              onClick: e[13] || (e[13] = (n) => C("expand"))
            }, [
              r(o, {
                name: "Maximize2",
                size: 12
              }),
              M(" " + y(i("ai_expand")), 1)
            ]),
            a("button", {
              class: "ebb-ai-menu__item",
              role: "menuitem",
              onClick: e[14] || (e[14] = (n) => C("translate"))
            }, [
              r(o, {
                name: "Languages",
                size: 12
              }),
              M(" " + y(i("ai_translate")), 1)
            ]),
            T.value ? (c(), g("div", $e, [
              Y(a("input", {
                "onUpdate:modelValue": e[15] || (e[15] = (n) => d.value = n),
                class: "ebb-ai-menu__prompt-input",
                placeholder: i("ai_prompt_placeholder"),
                onKeydown: [
                  j(D, ["enter"]),
                  e[16] || (e[16] = $(() => {
                  }, ["stop"]))
                ]
              }, null, 40, Ee), [
                [G, d.value]
              ]),
              a("button", {
                class: "ebb-ai-menu__prompt-btn",
                disabled: !d.value.trim(),
                onClick: D
              }, [
                r(o, {
                  name: "Send",
                  size: 12
                })
              ], 8, Le)
            ])) : h("", !0)
          ], 32)) : h("", !0)
        ])
      ], 64)) : h("", !0)
    ], 32)) : h("", !0);
  }
}), Re = /* @__PURE__ */ F({
  __name: "InlineTextEditor",
  props: {
    content: {},
    rect: {}
  },
  emits: ["save", "close"],
  setup(m, { emit: t }) {
    const L = m, s = t, k = A(null), v = S(O, void 0), _ = R(() => (v == null ? void 0 : v.mergeTags) ?? []), T = W([
      ne.configure({
        heading: { levels: [1, 2, 3, 4] }
      }),
      ie.configure({ openOnClick: !1 }),
      Z,
      ee,
      ae.configure({ types: ["heading", "paragraph"] }),
      te,
      be
    ]), d = le({
      content: L.content,
      extensions: T,
      editorProps: {
        attributes: {
          class: "ebb-inline-editor__content"
        }
      },
      onUpdate: () => {
      }
    });
    q(d, (f) => {
      f && J(() => f.commands.focus("end"));
    }, { immediate: !0 });
    function P() {
      d.value && s("save", d.value.getHTML());
    }
    function z() {
      P(), s("close");
    }
    function B(f) {
      f.key === "Escape" && (f.preventDefault(), z());
    }
    return Q(() => {
      var f;
      (f = d.value) == null || f.destroy();
    }), (f, U) => (c(), g("div", {
      class: "ebb-inline-editor-wrapper",
      onKeydown: B
    }, [
      a("div", {
        ref_key: "toolbarRef",
        ref: k,
        class: "ebb-inline-editor__toolbar-pos",
        style: V({
          top: Math.max(0, m.rect.top - 44) + "px",
          left: m.rect.left + "px",
          width: m.rect.width + "px"
        })
      }, [
        r(Pe, {
          editor: E(d) ?? null,
          "merge-tags": _.value
        }, null, 8, ["editor", "merge-tags"])
      ], 4),
      a("div", {
        class: "ebb-inline-editor",
        style: V({
          top: m.rect.top + "px",
          left: m.rect.left + "px",
          width: m.rect.width + "px",
          minHeight: m.rect.height + "px"
        })
      }, [
        E(d) ? (c(), X(E(re), {
          key: 0,
          editor: E(d)
        }, null, 8, ["editor"])) : h("", !0)
      ], 4),
      a("div", {
        class: "ebb-inline-editor__backdrop",
        onClick: z
      })
    ], 32));
  }
});
export {
  Re as default
};
//# sourceMappingURL=InlineTextEditor-CUzk0iFY.js.map
