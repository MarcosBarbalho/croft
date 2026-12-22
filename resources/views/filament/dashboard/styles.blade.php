{{-- Estilos do dashboard (o painel não usa Tailwind: CSS próprio, só nesta página). --}}
<style>
    .tdash { --tdash-muted: rgb(82 97 119); --tdash-up: rgb(21 128 61); --tdash-down: rgb(161 98 7); --tdash-gap: rgb(255 255 255); --tdash-heat-low: rgb(222 232 243); --tdash-heat-high: rgb(23 78 130); }
    .dark .tdash { --tdash-muted: rgb(148 163 184); --tdash-up: rgb(74 222 128); --tdash-down: rgb(250 204 21); --tdash-gap: rgb(15 23 42); --tdash-heat-low: rgb(22 36 58); --tdash-heat-high: rgb(185 211 236); }
    .tdash { display: grid; gap: 1.25rem; font-variant-numeric: tabular-nums; }
    /* Tipos de pedido (CategoryColors): paleta validada para daltonismo nesta ordem. */
    .tdash { --tdash-cat-1: #257de0; --tdash-cat-2: #f47230; --tdash-cat-3: #00b894; --tdash-cat-4: #f2a600; --tdash-cat-5: #ee7fac; --tdash-cat-6: #008a17; --tdash-cat-7: #6a4ce2; --tdash-cat-8: #ec4647; --tdash-cat-rest: #8b95a3; }
    .dark .tdash { --tdash-cat-1: #338ced; --tdash-cat-2: #e76624; --tdash-cat-3: #00a888; --tdash-cat-4: #d28e05; --tdash-cat-5: #e24d8b; --tdash-cat-6: #0aac23; --tdash-cat-7: #9887ef; --tdash-cat-8: #eb6263; --tdash-cat-rest: #64748b; }
    .tdash-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between; }
    .tdash-tabs { display: flex; gap: .25rem; border-bottom: 1px solid rgba(127, 127, 127, .25); }
    .tdash-tab { padding: .6rem .9rem; font-weight: 500; color: var(--tdash-muted); border-bottom: 2px solid transparent; margin-bottom: -1px; cursor: pointer; background: none; }
    .tdash-tab[aria-selected="true"] { color: inherit; border-bottom-color: var(--primary-400, #7aa2c7); }
    .tdash-seg { display: inline-flex; gap: 2px; padding: 3px; border-radius: .6rem; border: 1px solid rgba(127, 127, 127, .25); }
    .tdash-seg button { padding: .3rem .7rem; border-radius: .4rem; font-size: .8125rem; font-weight: 500; color: var(--tdash-muted); }
    .tdash-seg button[aria-pressed="true"] { background: rgba(127, 127, 127, .2); color: inherit; }
    .tdash-dates { display: inline-flex; flex-wrap: wrap; gap: .5rem; align-items: center; font-size: .8125rem; }
    .tdash-dates input { border-radius: .4rem; border: 1px solid rgba(127, 127, 127, .3); background: transparent; padding: .25rem .5rem; color: inherit; }
    .dark .tdash-dates input { color-scheme: dark; }
    .tdash-grid { display: grid; gap: 1rem; }
    .tdash-kpis { grid-template-columns: repeat(auto-fit, minmax(10.5rem, 1fr)); }
    .tdash-kpis--six { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    @media (max-width: 1400px) { .tdash-kpis--six { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tdash-blocks { display: grid; gap: 1rem; grid-template-columns: repeat(12, minmax(0, 1fr)); }
    .tdash-b-3 { grid-column: span 3; } .tdash-b-4 { grid-column: span 4; } .tdash-b-6 { grid-column: span 6; } .tdash-b-8 { grid-column: span 8; } .tdash-b-12 { grid-column: span 12; }
    @media (max-width: 1400px) { .tdash-b-3 { grid-column: span 6; } .tdash-b-6, .tdash-b-8 { grid-column: span 12; } }
    @media (max-width: 1100px) { .tdash-b-4 { grid-column: span 6; } }
    @media (max-width: 700px) { .tdash-blocks > * { grid-column: 1 / -1; } }
    .tdash-attention { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(18rem, 100%), 1fr)); border-radius: .75rem; border: 1px solid rgba(202, 138, 4, .4); background: rgba(250, 204, 21, .07); }
    .tdash-attention__item { display: flex; align-items: center; padding-inline-end: .6rem; }
    .tdash-attention__item > a { flex: 1; min-width: 0; display: flex; align-items: center; gap: .9rem; padding: .9rem .6rem .9rem 1.1rem; }
    .tdash-attention__item:hover { background: rgba(250, 204, 21, .08); }
    .tdash-attention__value { font-size: 1.6rem; font-weight: 600; letter-spacing: -.02em; color: var(--tdash-down); }
    .tdash-attention__text { flex: 1; min-width: 0; font-weight: 500; line-height: 1.3; }
    .tdash-attention__text .tdash-help { font-weight: 400; }
    .tdash-kpi__row { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
    .tdash svg.tdash-spark { width: 40%; max-width: 6rem; height: 2rem; flex: none; }
    .tdash-cols { display: flex; align-items: flex-end; gap: .5rem; min-height: 9rem; }
    .tdash-col { flex: 1; min-width: 0; display: grid; justify-items: center; gap: .3rem; }
    .tdash-col__value { font-size: .75rem; font-weight: 500; }
    .tdash-col__bar { width: 70%; min-height: 2px; border-radius: 4px 4px 0 0; background: var(--primary-400, #7aa2c7); }
    .tdash-col__label { max-width: 100%; overflow: hidden; text-overflow: ellipsis; font-size: .75rem; color: var(--tdash-muted); text-align: center; }
    .tdash-big { font-size: 2.75rem; font-weight: 600; letter-spacing: -.03em; line-height: 1.1; }
    .tdash-21 { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
    .tdash-12 { grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); }
    .tdash-11 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .tdash-111 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1100px) { .tdash-21, .tdash-12, .tdash-11, .tdash-111 { grid-template-columns: minmax(0, 1fr); } }
    .tdash-card { border-radius: .75rem; border: 1px solid rgba(127, 127, 127, .2); background: rgba(127, 127, 127, .06); padding: 1.1rem 1.25rem; display: grid; grid-template-columns: minmax(0, 1fr); gap: .85rem; align-content: start; min-width: 0; }
    .tdash-card--flush { padding: 0; overflow: hidden; }
    .tdash-card--flush > .tdash-head { padding: 1.1rem 1.25rem 0; }
    .tdash-head { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; }
    .tdash-head h2 { font-size: 1rem; font-weight: 600; margin: 0; }
    .tdash-title { display: flex; align-items: center; gap: .3rem; min-width: 0; }
    .tdash-title h2 { font-size: 1rem; font-weight: 600; margin: 0; }
    .tdash-kpi .tdash-title { justify-content: space-between; }
    .tdash-info { display: inline-flex; flex: none; }
    .tdash-info__button { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; margin: -.25rem; border-radius: 999px; color: var(--tdash-muted); cursor: pointer; }
    .tdash-info__button:hover { color: inherit; background: rgba(127, 127, 127, .16); }
    .tdash .tdash-info__button svg { width: 1.15rem; height: 1.15rem; }
    .tdash-info__panel { position: fixed; inset: auto; margin: 0; width: min(24rem, calc(100vw - 1rem)); max-height: calc(100vh - 1rem); overflow-y: auto; padding: 1rem 1.1rem; border-radius: .75rem; border: 1px solid rgba(127, 127, 127, .35); background: var(--tdash-gap); color: rgb(15 23 42); box-shadow: 0 16px 40px rgba(0, 0, 0, .3); font-size: .8125rem; line-height: 1.5; text-align: start; }
    .dark .tdash-info__panel { color: rgb(226 232 240); }
    .tdash-info__head { display: flex; justify-content: space-between; align-items: start; gap: .75rem; font-size: .9375rem; }
    .tdash-info__head button { flex: none; width: 1.75rem; height: 1.75rem; margin: -.2rem -.4rem 0 0; border-radius: .4rem; font-size: 1.25rem; line-height: 1; color: var(--tdash-muted); }
    .tdash-info__panel dl { margin: .6rem 0 0; }
    .tdash-info__panel dt { font-size: .75rem; font-weight: 600; color: var(--tdash-muted); }
    .tdash-info__panel dd { margin: .1rem 0 .7rem; }
    .tdash-info__panel dd:last-child { margin-bottom: 0; }
    .tdash-help { font-size: .75rem; color: var(--tdash-muted); margin: 0; }
    .tdash-kpi { display: grid; gap: .2rem; padding: 1rem 1.1rem; }
    .tdash-kpi__label { color: var(--tdash-muted); font-size: .8125rem; }
    .tdash-kpi__value { font-size: 1.6rem; font-weight: 600; letter-spacing: -.02em; line-height: 1.2; }
    .tdash-kpi__note { font-size: .75rem; color: var(--tdash-muted); }
    .tdash-good { color: var(--tdash-up); }
    .tdash-bad { color: var(--tdash-down); }
    .tdash-sub { font-size: .75rem; font-weight: 500; color: var(--tdash-muted); margin-bottom: -.5rem; }
    .tdash svg { display: block; width: 100%; height: auto; overflow: visible; }
    .tdash-scroll { min-width: 0; }
    @media (max-width: 700px) {
        .tdash-scroll { overflow-x: auto; }
        .tdash-scroll > svg { min-width: var(--chart-min); }
        .tdash-kpis, .tdash-kpis--six { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .tdash svg.tdash-spark { display: none; }
    }
    .tdash-grid-line { stroke: rgba(127, 127, 127, .18); stroke-width: 1; }
    .tdash-axis { fill: var(--tdash-muted); font-size: 11px; }
    .tdash-marker { stroke: var(--tdash-muted); stroke-dasharray: 3 3; }
    .tdash-marker-label { fill: currentColor; font-size: 11px; font-weight: 500; }
    .tdash-hbar { display: grid; grid-template-columns: minmax(6rem, 9rem) 1fr minmax(2.75rem, auto); gap: .6rem; align-items: center; font-size: .875rem; }
    .tdash-hbar > span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    /* Nos quadros, rótulos longos (faixas de valor, títulos) quebram em até 2 linhas. */
    .tdash-blocks .tdash-hbar { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) minmax(2.5rem, auto); line-height: 1.3; }
    .tdash-blocks .tdash-hbar > span:first-child { white-space: normal; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
    .tdash-track { height: .6rem; border-radius: 999px; background: rgba(127, 127, 127, .18); overflow: hidden; }
    .tdash-track > span { display: block; height: 100%; border-radius: 999px; background: var(--primary-400, #7aa2c7); }
    .tdash-num { text-align: end; white-space: nowrap; }
    .tdash-funnel-step { font-size: .75rem; color: var(--tdash-muted); grid-column: 2 / 4; margin-top: -.35rem; }
    .tdash-note { padding: .7rem .85rem; border-radius: .6rem; background: rgba(122, 162, 199, .1); font-size: .8125rem; }
    .tdash-legend { display: flex; flex-wrap: wrap; gap: .4rem .9rem; font-size: .75rem; }
    .tdash-legend span, .tdash-swatch-row { display: inline-flex; align-items: center; gap: .4rem; }
    .tdash-swatch { width: .65rem; height: .65rem; border-radius: 3px; display: inline-block; flex-shrink: 0; }
    .tdash-stack { display: flex; height: .75rem; border-radius: 999px; overflow: hidden; gap: 2px; }
    .tdash-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .tdash-table th { text-align: start; font-size: .75rem; font-weight: 500; color: var(--tdash-muted); padding: .6rem 1rem; border-bottom: 1px solid rgba(127, 127, 127, .2); }
    .tdash-table td { padding: .6rem 1rem; border-bottom: 1px solid rgba(127, 127, 127, .12); }
    .tdash-table tr:last-child td { border-bottom: 0; }
    .tdash-table .tdash-num, .tdash-table th.tdash-num { text-align: end; }
    .tdash-table--inset th, .tdash-table--inset td { padding-inline: .5rem; }
    .tdash-table--inset tr > :first-child { padding-inline-start: 0; }
    .tdash-table--inset tr > :last-child { padding-inline-end: 0; }
    .tdash-scroll--tall { max-height: 22rem; overflow-y: auto; }
    .tdash-btn { display: inline-flex; align-items: center; min-height: 2.1rem; padding: .3rem .9rem; border-radius: .5rem; border: 1px solid rgba(127, 127, 127, .35); font-size: .8125rem; font-weight: 500; }
    .tdash-btn:hover { background: rgba(127, 127, 127, .14); }
    .tdash-btn--primary, .tdash-btn--primary:hover { background: var(--primary-400, #7aa2c7); border-color: transparent; color: rgb(2 6 23); }
    .tdash-btn:disabled { opacity: .45; }
    .tdash-actions { display: inline-flex; flex-wrap: wrap; gap: .5rem; align-items: center; font-size: .8125rem; }
    .tdash-editbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; padding: .85rem 1.1rem; border-radius: .75rem; border: 1px solid var(--primary-400, #7aa2c7); background: rgba(122, 162, 199, .12); }
    .tdash-tools { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; font-size: .75rem; }
    .tdash-tools button, .tdash-tools select { min-height: 1.9rem; padding: .2rem .55rem; border-radius: .4rem; border: 1px solid rgba(127, 127, 127, .35); background: transparent; font-size: .75rem; }
    .tdash-tools button:disabled { opacity: .35; }
    .tdash-handle { cursor: grab; padding: .2rem .4rem; font-size: 1rem; color: var(--tdash-muted); touch-action: none; }
    .tdash-work { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr) 23rem; align-items: start; }
    .tdash-builder { grid-column: 2; grid-row: 1; position: sticky; top: 5rem; border-color: var(--primary-400, #7aa2c7); }
    .tdash-work > .tdash-blocks { grid-column: 1; grid-row: 1; }
    @media (max-width: 1100px) { .tdash-work { grid-template-columns: minmax(0, 1fr); } .tdash-builder, .tdash-work > .tdash-blocks { grid-column: 1; grid-row: auto; position: static; } }
    .tdash-field { display: grid; gap: .35rem; font-size: .8125rem; font-weight: 500; }
    .tdash-field select, .tdash-field > input { width: 100%; min-height: 2.4rem; padding: .4rem .7rem; border-radius: .5rem; border: 1px solid rgba(127, 127, 127, .35); background: transparent; font-weight: 400; }
    .tdash select option { background: var(--tdash-gap); }
    .tdash-preview { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; padding: .9rem; border-radius: .6rem; border: 1px dashed rgba(127, 127, 127, .4); }
    .tdash-preview h3 { margin: 0; font-size: .9rem; font-weight: 600; }
    .tdash-preview .tdash-hbar { grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) minmax(2.5rem, auto); }
    .tdash-ignored { font-style: italic; }
    .tdash-filter-area { display: grid; gap: .6rem; }
    .tdash-filters { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; font-size: .8125rem; }
    .tdash-filters__sep { width: 1px; height: 1.4rem; background: rgba(127, 127, 127, .3); }
    .tdash-filter { position: relative; }
    .tdash-chip { display: inline-flex; align-items: center; gap: .35rem; min-height: 2.1rem; padding: .3rem .8rem; border-radius: 999px; border: 1px solid rgba(127, 127, 127, .3); font-size: .8125rem; font-weight: 500; }
    .tdash-chip[data-active] { border-color: var(--primary-400, #7aa2c7); background: rgba(122, 162, 199, .16); }
    .tdash-chip--saved button:last-child { color: var(--tdash-muted); padding: 0 .2rem; font-size: 1rem; line-height: 1; }
    .tdash-menu { position: absolute; z-index: 20; top: calc(100% + .35rem); inset-inline-start: 0; width: max-content; min-width: 12rem; max-width: min(20rem, 80vw); max-height: 20rem; overflow-y: auto; padding: .5rem; border-radius: .6rem; border: 1px solid rgba(127, 127, 127, .3); background: var(--tdash-gap); box-shadow: 0 12px 28px rgba(0, 0, 0, .25); }
    .tdash-menu__title { display: flex; justify-content: space-between; gap: .75rem; width: 100%; padding: .45rem .5rem; font-weight: 500; text-align: start; }
    .tdash-menu__item { display: flex; align-items: center; gap: .55rem; padding: .4rem .5rem; border-radius: .4rem; cursor: pointer; }
    .tdash-menu__item:hover { background: rgba(127, 127, 127, .14); }
    .tdash-menu__item input { width: 1rem; height: 1rem; flex: none; accent-color: var(--primary-500, #4f86b8); }
    .tdash-save { display: inline-flex; align-items: center; gap: .5rem; }
    .tdash-save input { width: 11rem; min-height: 2.1rem; padding: .3rem .7rem; border-radius: .5rem; border: 1px solid rgba(127, 127, 127, .3); background: transparent; font-size: .8125rem; }
    .tdash button:focus-visible, .tdash a:focus-visible, .tdash input:focus-visible, .tdash select:focus-visible { outline: 2px solid var(--primary-400, #7aa2c7); outline-offset: 2px; }
    .tdash-inline-bar { height: .45rem; border-radius: 999px; background: rgba(127, 127, 127, .18); overflow: hidden; min-width: 4rem; }
    .tdash-inline-bar > span { display: block; height: 100%; background: var(--primary-400, #7aa2c7); border-radius: 999px; }
    .tdash-heat { display: grid; grid-template-columns: 2.25rem repeat(24, minmax(0, 1fr)); gap: 3px; align-items: center; }
    .tdash-heat__cell { height: 1.35rem; border-radius: 3px; }
    .tdash-heat__label { font-size: .75rem; color: var(--tdash-muted); }
    .tdash details summary { cursor: pointer; font-size: .75rem; color: var(--tdash-muted); }
    .tdash details[open] summary { margin-bottom: .5rem; }
    .tdash-empty { font-size: .875rem; color: var(--tdash-muted); }
    .dark .tdash-link { color: var(--primary-400, #7aa2c7); }
    .tdash-link { color: var(--primary-700, #2b5c86); font-size: .8125rem; }
    .tdash-badge { display: inline-flex; padding: .1rem .55rem; border-radius: 999px; font-size: .75rem; font-weight: 500; background: rgba(127, 127, 127, .18); }
    .sr-only-dash { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
</style>
