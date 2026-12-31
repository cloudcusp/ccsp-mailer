import { defineComponent as u, inject as f, ref as p, watch as h, onMounted as _, onBeforeUnmount as g, openBlock as E, createElementBlock as M } from "vue";
import { E as j, o as x, l as C, h as k, k as v, d as y, i as w, x as D, a as c } from "./codemirror-CWpT3Qh8.js";
import { E as S, m as b, d as B } from "./index-7w9MGqVi.js";
const A = /* @__PURE__ */ u({
  __name: "CodeEditor",
  setup(T) {
    const n = f(S), r = p(null);
    let e = null, a = !1;
    function i() {
      return B(n.document.value);
    }
    function l(t) {
      const o = j.create({
        doc: i(),
        extensions: [
          C(),
          k(),
          v.of([...y, w]),
          D(),
          x,
          c.updateListener.of((s) => {
            if (s.docChanged) {
              a = !0;
              const m = s.state.doc.toString();
              try {
                const d = b(m);
                n.replaceDocument(d);
              } catch {
              }
            }
          }),
          c.theme({
            "&": { height: "100%", fontSize: "13px" },
            ".cm-scroller": { overflow: "auto" },
            ".cm-content": { fontFamily: "'JetBrains Mono', 'Fira Code', monospace" }
          })
        ]
      });
      e = new c({ state: o, parent: t });
    }
    return h(
      () => n.document.value,
      () => {
        if (a) {
          a = !1;
          return;
        }
        if (!e) return;
        const t = i(), o = e.state.doc.toString();
        t !== o && e.dispatch({
          changes: { from: 0, to: e.state.doc.length, insert: t }
        });
      },
      { deep: !0 }
    ), _(() => {
      r.value && l(r.value);
    }), g(() => {
      e == null || e.destroy(), e = null;
    }), (t, o) => (E(), M("div", {
      ref_key: "editorContainer",
      ref: r,
      class: "ebb-code-editor"
    }, null, 512));
  }
});
export {
  A as default
};
//# sourceMappingURL=CodeEditor-DURYryUw.js.map
