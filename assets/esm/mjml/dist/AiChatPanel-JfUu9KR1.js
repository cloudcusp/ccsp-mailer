import { ref as y, defineComponent as te, inject as B, computed as K, watch as J, openBlock as o, createElementBlock as r, createElementVNode as i, normalizeClass as Y, toDisplayString as _, unref as l, createCommentVNode as k, createVNode as v, createTextVNode as A, withDirectives as V, Fragment as I, renderList as R, vShow as ae, vModelText as se, nextTick as ne } from "vue";
import { p as W, A as H, c as ie, d as le, e as ce, a as oe, D as re, E as ue, b as _e, _ as p } from "./index-7w9MGqVi.js";
function de(w) {
  const c = w.trim();
  return !!(c.startsWith("{") || /```(?:json)?\s*\n?\s*\{/.test(c) || c.includes('"version"') && c.includes('"body"') && c.includes('"mj-body"') || c.includes('"headAttributes"') && c.includes('"mj-body"'));
}
function X(w) {
  return w.body.children.length > 0;
}
function he(w, c, N, f) {
  const n = y([]), T = y(!1), g = y(null), d = y(null), h = y(""), m = y("");
  let b = "", S;
  function C() {
    return ie({
      mergeTags: f == null ? void 0 : f.mergeTags,
      promptPrefix: f == null ? void 0 : f.promptPrefix,
      promptSuffix: f == null ? void 0 : f.promptSuffix
    });
  }
  function P() {
    const a = [...n.value], e = d.value ?? c.value;
    if (X(e)) {
      const t = JSON.stringify(e, null, 2), u = {
        role: "user",
        content: `[${d.value ? "CURRENT_PREVIEW_TEMPLATE_JSON — This is the template you just generated that is being previewed. The user wants to refine THIS template. Make ONLY the requested changes and return the complete updated JSON." : "CURRENT_TEMPLATE_JSON — This is the template currently loaded in the editor. When I ask for changes, modify this and return the complete updated JSON. When I ask for a completely new template, ignore this and create from scratch."}]

${t}`
      };
      a.splice(a.length - 1, 0, u);
    }
    return a;
  }
  function $(a) {
    const e = a.body.children.length, t = x(a.body, "mj-image"), s = x(a.body, "mj-button"), u = [`${e} section${e !== 1 ? "s" : ""}`];
    return t > 0 && u.push(`${t} image${t !== 1 ? "s" : ""}`), s > 0 && u.push(`${s} button${s !== 1 ? "s" : ""}`), u.join(", ");
  }
  function x(a, e) {
    let t = a.type === e ? 1 : 0;
    if (a.children)
      for (const s of a.children)
        t += x(s, e);
    return t;
  }
  async function z(a, e) {
    if (w.generateTemplateStream) {
      let t = "";
      for await (const s of w.generateTemplateStream(a, e))
        t += s, m.value = t;
      return t;
    } else
      return await w.generateTemplate(a, e);
  }
  async function E(a, e) {
    d.value = a;
    const t = le(a), s = await ce(t);
    h.value = s.html;
    const u = $(a);
    n.value.push({
      role: "assistant",
      content: e ? `Template updated (${u}). Review the changes and apply or discard.` : `Template created (${u}). Apply it to load it in the editor.`
    });
  }
  async function L(a, e) {
    if (!w.generateTemplate && !w.generateTemplateStream) return;
    b = a, S = e, g.value = null, m.value = "";
    const t = { role: "user", content: a };
    e && e.length > 0 && (t.attachments = e), n.value.push(t), T.value = !0;
    try {
      const s = C(), u = !!d.value || X(c.value), M = P();
      d.value = null;
      const U = await z(M, s);
      if (de(U))
        try {
          const D = W(U);
          await E(D, u);
        } catch (D) {
          if (D instanceof H) {
            m.value = "";
            const q = {
              role: "user",
              content: "Your previous response could not be parsed. Please re-send ONLY the raw JSON EmailDocument, starting with { and ending with }. No text, no code fences, no markdown — just the JSON object."
            };
            n.value.push(q);
            const Z = P(), Q = await z(Z, s);
            n.value.pop();
            const ee = W(Q);
            await E(ee, u);
          } else
            throw D;
        }
      else
        n.value.push({
          role: "assistant",
          content: U.trim()
        });
    } catch (s) {
      s instanceof H || s instanceof Error ? g.value = s.message : g.value = "An unexpected error occurred", n.value.pop();
    } finally {
      T.value = !1, m.value = "";
    }
  }
  function O() {
    d.value && (N(d.value), d.value = null, h.value = "");
  }
  function F() {
    d.value = null, h.value = "";
  }
  function G() {
    n.value = [], g.value = null, d.value = null, h.value = "", m.value = "", b = "";
  }
  async function j() {
    b && (g.value = null, await L(b, S));
  }
  return {
    messages: n,
    isGenerating: T,
    error: g,
    lastGeneratedTemplate: d,
    previewHtml: h,
    streamBuffer: m,
    sendMessage: L,
    applyTemplate: O,
    discardTemplate: F,
    clearConversation: G,
    retry: j
  };
}
const me = { class: "ebb-ai-chat" }, be = {
  key: 0,
  class: "ebb-ai-chat__tabs"
}, ve = {
  key: 1,
  class: "ebb-ai-chat__preview"
}, pe = ["srcdoc", "title"], fe = { class: "ebb-ai-chat__actions" }, ge = {
  key: 0,
  class: "ebb-ai-chat__welcome"
}, ye = { class: "ebb-ai-chat__welcome-icon" }, we = { class: "ebb-ai-chat__welcome-title" }, Te = { class: "ebb-ai-chat__welcome-hint" }, ke = { class: "ebb-ai-chat__suggestions" }, Ce = ["onClick"], Ee = {
  key: 0,
  class: "ebb-ai-chat__attachments"
}, Ae = ["src", "alt"], Se = {
  key: 1,
  class: "ebb-ai-chat__attachment-file"
}, $e = { class: "ebb-ai-chat__msg-text" }, xe = {
  key: 1,
  class: "ebb-ai-chat__actions"
}, Me = {
  key: 2,
  class: "ebb-ai-chat__thinking"
}, Ne = {
  key: 3,
  class: "ebb-ai-chat__error"
}, Pe = { class: "ebb-ai-chat__error-text" }, ze = { class: "ebb-ai-chat__input-area" }, Le = {
  key: 0,
  class: "ebb-ai-chat__pending"
}, je = ["src", "alt"], De = {
  key: 1,
  class: "ebb-ai-chat__pending-file"
}, Ie = { class: "ebb-ai-chat__pending-name" }, Re = ["onClick"], Oe = {
  key: 1,
  class: "ebb-ai-chat__attach-error"
}, Fe = { class: "ebb-ai-chat__input-row" }, Ge = ["placeholder", "disabled"], Ue = { class: "ebb-ai-chat__input-buttons" }, Be = ["title", "disabled"], Je = ["disabled"], Ye = {
  key: 2,
  class: "ebb-ai-chat__footer"
}, Ke = 10 * 1024 * 1024, Ve = "image/png,image/jpeg,image/gif,image/webp,image/svg+xml,application/pdf", Xe = /* @__PURE__ */ te({
  __name: "AiChatPanel",
  setup(w) {
    const c = B(oe, re), N = B(ue), f = B(_e), n = he(f.aiProvider, N.document, N.replaceDocument, {
      mergeTags: f.mergeTags
    }), T = y(""), g = y(), d = y(), h = y([]), m = y(null), b = y("chat"), S = K(() => n.messages.value.length > 0), C = K(() => !!n.lastGeneratedTemplate.value), P = [
      "Create a professional newsletter",
      "Design a welcome email for a SaaS product",
      "Promotional email with 30% discount",
      "Event invitation with modern design"
    ];
    async function $() {
      const a = T.value.trim();
      if (!a || n.isGenerating.value) return;
      const e = h.value.length > 0 ? [...h.value] : void 0;
      T.value = "", h.value = [], m.value = null, await n.sendMessage(a, e), E();
    }
    function x(a) {
      T.value = a, $();
    }
    function z(a) {
      a.key === "Enter" && !a.shiftKey && (a.preventDefault(), $());
    }
    function E() {
      ne(() => {
        g.value && (g.value.scrollTop = g.value.scrollHeight);
      });
    }
    function L() {
      var a;
      (a = d.value) == null || a.click();
    }
    async function O(a) {
      const e = a.target, t = e.files;
      if (!(!t || t.length === 0)) {
        m.value = null;
        for (const s of Array.from(t)) {
          if (s.size > Ke) {
            m.value = c.ai_chat_file_too_large;
            continue;
          }
          try {
            const u = await F(s);
            h.value.push({
              mimeType: s.type,
              data: u,
              name: s.name
            });
          } catch {
            m.value = "Failed to read file";
          }
        }
        e.value = "";
      }
    }
    function F(a) {
      return new Promise((e, t) => {
        const s = new FileReader();
        s.onload = () => {
          const M = s.result.split(",")[1];
          e(M);
        }, s.onerror = t, s.readAsDataURL(a);
      });
    }
    function G(a) {
      h.value.splice(a, 1);
    }
    function j(a) {
      return a.mimeType.startsWith("image/") ? `data:${a.mimeType};base64,${a.data}` : null;
    }
    return J(() => n.messages.value.length, E), J(() => n.streamBuffer.value, E), J(() => n.lastGeneratedTemplate.value, (a) => {
      b.value = a ? "preview" : "chat";
    }), (a, e) => (o(), r("div", me, [
      C.value ? (o(), r("div", be, [
        i("button", {
          class: Y(["ebb-ai-chat__tab", { "ebb-ai-chat__tab--active": b.value === "chat" }]),
          onClick: e[0] || (e[0] = (t) => b.value = "chat")
        }, _(l(c).ai_chat), 3),
        i("button", {
          class: Y(["ebb-ai-chat__tab", { "ebb-ai-chat__tab--active": b.value === "preview" }]),
          onClick: e[1] || (e[1] = (t) => b.value = "preview")
        }, _(l(c).ai_chat_preview), 3)
      ])) : k("", !0),
      C.value && b.value === "preview" ? (o(), r("div", ve, [
        i("iframe", {
          class: "ebb-ai-chat__preview-iframe",
          srcdoc: l(n).previewHtml.value,
          sandbox: "allow-same-origin",
          title: l(c).ai_chat_preview_hint
        }, null, 8, pe),
        i("div", fe, [
          i("button", {
            class: "ebb-ai-chat__action-apply",
            onClick: e[2] || (e[2] = (t) => l(n).applyTemplate())
          }, [
            v(p, {
              name: "Check",
              size: 13
            }),
            A(" " + _(l(c).ai_chat_apply), 1)
          ]),
          e[9] || (e[9] = i("span", { class: "ebb-ai-chat__actions-sep" }, null, -1)),
          i("button", {
            class: "ebb-ai-chat__action-discard",
            onClick: e[3] || (e[3] = (t) => l(n).discardTemplate())
          }, [
            v(p, {
              name: "X",
              size: 13
            }),
            A(" " + _(l(c).ai_chat_discard), 1)
          ])
        ])
      ])) : k("", !0),
      V(i("div", {
        ref_key: "messagesContainer",
        ref: g,
        class: "ebb-ai-chat__messages"
      }, [
        !S.value && !l(n).isGenerating.value ? (o(), r("div", ge, [
          i("div", ye, [
            v(p, {
              name: "Sparkles",
              size: 20
            })
          ]),
          i("p", we, _(l(c).ai_chat_welcome), 1),
          i("p", Te, _(l(c).ai_chat_welcome_hint), 1),
          i("div", ke, [
            (o(), r(I, null, R(P, (t) => i("button", {
              key: t,
              class: "ebb-ai-chat__suggestion",
              onClick: (s) => x(t)
            }, _(t), 9, Ce)), 64))
          ])
        ])) : k("", !0),
        (o(!0), r(I, null, R(l(n).messages.value, (t, s) => (o(), r("div", {
          key: s,
          class: Y(["ebb-ai-chat__msg", t.role === "user" ? "ebb-ai-chat__msg--user" : "ebb-ai-chat__msg--assistant"])
        }, [
          t.attachments && t.attachments.length > 0 ? (o(), r("div", Ee, [
            (o(!0), r(I, null, R(t.attachments, (u, M) => (o(), r("div", {
              key: M,
              class: "ebb-ai-chat__attachment-thumb"
            }, [
              u.mimeType.startsWith("image/") ? (o(), r("img", {
                key: 0,
                src: `data:${u.mimeType};base64,${u.data}`,
                alt: u.name || "Attachment",
                class: "ebb-ai-chat__attachment-img"
              }, null, 8, Ae)) : (o(), r("div", Se, [
                v(p, {
                  name: "FileText",
                  size: 14
                }),
                i("span", null, _(u.name || "Document"), 1)
              ]))
            ]))), 128))
          ])) : k("", !0),
          i("span", $e, _(t.content), 1)
        ], 2))), 128)),
        C.value && b.value === "chat" ? (o(), r("div", xe, [
          i("button", {
            class: "ebb-ai-chat__action-apply",
            onClick: e[4] || (e[4] = (t) => l(n).applyTemplate())
          }, [
            v(p, {
              name: "Check",
              size: 13
            }),
            A(" " + _(l(c).ai_chat_apply), 1)
          ]),
          e[10] || (e[10] = i("span", { class: "ebb-ai-chat__actions-sep" }, null, -1)),
          i("button", {
            class: "ebb-ai-chat__action-discard",
            onClick: e[5] || (e[5] = (t) => l(n).discardTemplate())
          }, [
            v(p, {
              name: "X",
              size: 13
            }),
            A(" " + _(l(c).ai_chat_discard), 1)
          ])
        ])) : k("", !0),
        l(n).isGenerating.value ? (o(), r("div", Me, [
          e[11] || (e[11] = i("span", { class: "ebb-ai-chat__spinner" }, null, -1)),
          i("span", null, _(l(c).ai_chat_thinking), 1)
        ])) : k("", !0),
        l(n).error.value ? (o(), r("div", Ne, [
          v(p, {
            name: "AlertCircle",
            size: 14
          }),
          i("span", Pe, _(l(n).error.value), 1),
          i("button", {
            class: "ebb-ai-chat__error-retry",
            onClick: e[6] || (e[6] = (t) => l(n).retry())
          }, [
            v(p, {
              name: "RotateCcw",
              size: 12
            }),
            A(" " + _(l(c).ai_chat_retry), 1)
          ])
        ])) : k("", !0)
      ], 512), [
        [ae, !C.value || b.value === "chat"]
      ]),
      i("div", ze, [
        h.value.length > 0 ? (o(), r("div", Le, [
          (o(!0), r(I, null, R(h.value, (t, s) => (o(), r("div", {
            key: s,
            class: "ebb-ai-chat__pending-item"
          }, [
            j(t) ? (o(), r("img", {
              key: 0,
              src: j(t),
              alt: t.name || "Preview",
              class: "ebb-ai-chat__pending-img"
            }, null, 8, je)) : (o(), r("div", De, [
              v(p, {
                name: "FileText",
                size: 14
              })
            ])),
            i("span", Ie, _(t.name), 1),
            i("button", {
              class: "ebb-ai-chat__pending-remove",
              onClick: (u) => G(s)
            }, [
              v(p, {
                name: "X",
                size: 10
              })
            ], 8, Re)
          ]))), 128))
        ])) : k("", !0),
        m.value ? (o(), r("div", Oe, _(m.value), 1)) : k("", !0),
        i("div", Fe, [
          V(i("textarea", {
            "onUpdate:modelValue": e[7] || (e[7] = (t) => T.value = t),
            class: "ebb-ai-chat__textarea",
            placeholder: l(c).ai_chat_placeholder,
            rows: "1",
            disabled: l(n).isGenerating.value,
            onKeydown: z
          }, null, 40, Ge), [
            [se, T.value]
          ]),
          i("div", Ue, [
            i("button", {
              class: "ebb-ai-chat__icon-btn",
              title: l(c).ai_chat_attach,
              disabled: l(n).isGenerating.value,
              onClick: L
            }, [
              v(p, {
                name: "ImagePlus",
                size: 14
              })
            ], 8, Be),
            i("button", {
              class: "ebb-ai-chat__icon-btn ebb-ai-chat__icon-btn--send",
              disabled: !T.value.trim() || l(n).isGenerating.value,
              onClick: $
            }, [
              v(p, {
                name: "ArrowUp",
                size: 14
              })
            ], 8, Je)
          ])
        ]),
        S.value ? (o(), r("div", Ye, [
          i("button", {
            class: "ebb-ai-chat__new-btn",
            onClick: e[8] || (e[8] = (t) => l(n).clearConversation())
          }, [
            v(p, {
              name: "Plus",
              size: 12
            }),
            A(" " + _(l(c).ai_chat_new), 1)
          ])
        ])) : k("", !0),
        i("input", {
          ref_key: "fileInput",
          ref: d,
          type: "file",
          accept: Ve,
          multiple: "",
          style: { display: "none" },
          onChange: O
        }, null, 544)
      ])
    ]));
  }
});
export {
  Xe as default
};
//# sourceMappingURL=AiChatPanel-JfUu9KR1.js.map
