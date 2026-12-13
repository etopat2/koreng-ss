/* eslint vue/one-component-per-file: off, vue/require-default-prop: off */
import { computed, defineComponent, h, ref, type PropType, type VNode } from 'vue'
import SunRays from './brand/SunRays.vue'

const cls = (...values: Array<string | false | undefined>) => values.filter(Boolean).join(' ')
const buttonBase = 'kss-button'

export const Button = defineComponent({
  name: 'KssButton',
  props: { variant: { type: String, default: 'primary' }, loading: Boolean, disabled: Boolean, type: { type: String as PropType<'button' | 'submit' | 'reset'>, default: 'button' } },
  setup(props, { slots, attrs }) { return () => h('button', { ...attrs, type: props.type, disabled: props.disabled || props.loading, class: cls(buttonBase, `kss-button--${props.variant}`, attrs.class as string) }, [props.loading ? h('span', { class: 'kss-spinner', 'aria-hidden': 'true' }) : null, slots.default?.()]) },
})
export const IconButton = defineComponent({ name: 'IconButton', props: { label: { type: String, required: true } }, setup(props, { slots, attrs }) { return () => h('button', { ...attrs, type: 'button', class: cls('kss-icon-button', attrs.class as string), 'aria-label': props.label, title: props.label }, slots.default?.()) } })
export const Input = defineComponent({ name: 'KssInput', inheritAttrs: false, props: { modelValue: [String, Number], type: { type: String, default: 'text' }, label: String, placeholder: String, disabled: Boolean, required: Boolean, invalid: Boolean }, emits: ['update:modelValue', 'blur'], setup(props, { emit, attrs }) { return () => h('input', { ...attrs, class: cls('kss-control', props.invalid && 'is-invalid', attrs.class as string), type: props.type, value: props.modelValue, placeholder: props.placeholder, disabled: props.disabled, required: props.required, 'aria-label': props.label || attrs['aria-label'] as string, 'aria-invalid': props.invalid || undefined, onInput: (e: Event) => emit('update:modelValue', (e.target as HTMLInputElement).value), onBlur: () => emit('blur') }) } })
export const Textarea = defineComponent({ name: 'KssTextarea', props: { modelValue: String, rows: { type: Number, default: 4 }, placeholder: String }, emits: ['update:modelValue'], setup(props, { emit, attrs }) { return () => h('textarea', { ...attrs, class: cls('kss-control kss-textarea', attrs.class as string), rows: props.rows, value: props.modelValue, placeholder: props.placeholder, onInput: (e: Event) => emit('update:modelValue', (e.target as HTMLTextAreaElement).value) }) } })
export const Select = defineComponent({ name: 'KssSelect', props: { modelValue: String, options: { type: Array as PropType<Array<string | { label: string; value: string }>>, default: () => [] }, label: String }, emits: ['update:modelValue'], setup(props, { emit, slots, attrs }) { return () => h('select', { ...attrs, class: cls('kss-control', attrs.class as string), value: props.modelValue, 'aria-label': props.label || attrs['aria-label'] as string, onChange: (e: Event) => emit('update:modelValue', (e.target as HTMLSelectElement).value) }, [slots.default?.(), ...props.options.map(o => { const v = typeof o === 'string' ? o : o.value; return h('option', { key: v, value: v }, typeof o === 'string' ? o : o.label) })]) } })
export const Combobox = defineComponent({ name: 'KssCombobox', props: { modelValue: String, options: { type: Array as PropType<string[]>, default: () => [] }, label: { type: String, default: 'Choose an option' } }, emits: ['update:modelValue'], setup(props, { emit }) { const id = `combo-${Math.random().toString(36).slice(2)}`; return () => h('div', [h('input', { class: 'kss-control', list: id, value: props.modelValue, 'aria-label': props.label, onInput: (e: Event) => emit('update:modelValue', (e.target as HTMLInputElement).value) }), h('datalist', { id }, props.options.map(o => h('option', { value: o, key: o })))]) } })
export const DateInput = defineComponent({ name: 'DateInput', props: { modelValue: String, label: { type: String, default: 'Date' } }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('input', { class: 'kss-control', type: 'date', value: props.modelValue, 'aria-label': props.label, onInput: (e: Event) => emit('update:modelValue', (e.target as HTMLInputElement).value) }) } })
export const PhoneInput = defineComponent({ name: 'PhoneInput', props: { modelValue: String }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('input', { class: 'kss-control', type: 'tel', inputmode: 'tel', autocomplete: 'tel', placeholder: '+256 772 123 456', value: props.modelValue, 'aria-label': 'Phone number', onInput: (e: Event) => emit('update:modelValue', (e.target as HTMLInputElement).value) }) } })
export const isValidUgandanPhone = (value: string) => /^(\+256|0)(7[0-9]|3[0-9])\d{7}$/.test(value.replace(/[\s-]/g, ''))
export const PhoneInputValidated = defineComponent({ name: 'PhoneInputValidated', props: { modelValue: String }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('div', [h(PhoneInput, { modelValue: props.modelValue, 'onUpdate:modelValue': (v: string) => emit('update:modelValue', v) }), props.modelValue && !isValidUgandanPhone(props.modelValue) ? h('small', { class: 'kss-error' }, 'Please enter a phone number like 0772 123 456.') : null]) } })
export const MoneyInput = defineComponent({ name: 'MoneyInput', props: { modelValue: [String, Number], label: { type: String, default: 'Amount in UGX' } }, emits: ['update:modelValue'], setup(props, { emit }) { const display = computed(() => props.modelValue === '' || props.modelValue == null ? '' : Number(props.modelValue).toLocaleString('en-UG')); return () => h('div', { class: 'kss-money' }, [h('span', { 'aria-hidden': 'true' }, 'UGX'), h('input', { class: 'kss-control', inputmode: 'numeric', value: display.value, 'aria-label': props.label, onInput: (e: Event) => emit('update:modelValue', (e.target as HTMLInputElement).value.replace(/[^\d]/g, '')) })]) } })
export const Switch = defineComponent({ name: 'KssSwitch', props: { modelValue: Boolean, label: { type: String, required: true } }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('label', { class: 'kss-switch' }, [h('input', { type: 'checkbox', role: 'switch', checked: props.modelValue, onChange: (e: Event) => emit('update:modelValue', (e.target as HTMLInputElement).checked) }), h('span', { class: 'kss-switch__track', 'aria-hidden': 'true' }), h('span', props.label)]) } })
export const Checkbox = defineComponent({ name: 'KssCheckbox', props: { modelValue: Boolean, label: { type: String, required: true } }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('label', { class: 'kss-check' }, [h('input', { type: 'checkbox', checked: props.modelValue, onChange: (e: Event) => emit('update:modelValue', (e.target as HTMLInputElement).checked) }), h('span', props.label)]) } })
export const RadioCards = defineComponent({ name: 'RadioCards', props: { modelValue: String, options: { type: Array as PropType<Array<{ label: string; value: string; help?: string }>>, default: () => [] } }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('div', { class: 'kss-radio-cards', role: 'radiogroup' }, props.options.map(o => h('label', { class: cls('kss-radio-card', props.modelValue === o.value && 'is-selected'), key: o.value }, [h('input', { type: 'radio', name: 'radio-cards', value: o.value, checked: props.modelValue === o.value, onChange: () => emit('update:modelValue', o.value) }), h('strong', o.label), o.help ? h('small', o.help) : null]))) } })
export const FormField = defineComponent({ name: 'FormField', props: { label: { type: String, required: true }, hint: String, error: String, required: Boolean, forId: String }, setup(props, { slots }) { return () => h('div', { class: 'kss-field' }, [h('label', { for: props.forId }, [props.label, props.required ? h('span', ' · Required') : null]), slots.default?.(), props.hint ? h('small', { class: 'kss-hint' }, props.hint) : null, props.error ? h('small', { class: 'kss-error', role: 'alert' }, props.error) : null]) } })
export const Card = defineComponent({ name: 'KssCard', setup(_, { slots, attrs }) { return () => h('section', { ...attrs, class: cls('kss-card', attrs.class as string) }, slots.default?.()) } })
export const StatCard = defineComponent({ name: 'StatCard', props: { label: String, value: [String, Number], detail: String }, setup(props) { return () => h(Card, {}, { default: () => [h('span', { class: 'kss-stat-label' }, props.label), h('strong', { class: 'kss-stat-value' }, String(props.value ?? '—')), props.detail ? h('small', props.detail) : null] }) } })
export const StatusPill = defineComponent({ name: 'StatusPill', props: { label: { type: String, required: true }, tone: { type: String, default: 'neutral' } }, setup(props) { return () => h('span', { class: `kss-status kss-status--${props.tone}` }, [h('span', { 'aria-hidden': 'true' }, '●'), props.label]) } })
export const Badge = StatusPill
export const Tabs = defineComponent({ name: 'KssTabs', props: { modelValue: String, tabs: { type: Array as PropType<string[]>, default: () => [] } }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('div', { class: 'kss-tabs', role: 'tablist' }, props.tabs.map(t => h('button', { type: 'button', role: 'tab', 'aria-selected': props.modelValue === t, class: props.modelValue === t ? 'is-active' : '', onClick: () => emit('update:modelValue', t), key: t }, t))) } })
export const Stepper = defineComponent({ name: 'KssStepper', props: { steps: { type: Array as PropType<string[]>, default: () => [] }, current: { type: Number, default: 0 } }, setup(props) { return () => h('ol', { class: 'kss-stepper', 'aria-label': 'Progress' }, props.steps.map((s, i) => h('li', { class: i <= props.current ? 'is-current' : '', 'aria-current': i === props.current ? 'step' : undefined, key: s }, [h('span', { class: 'kss-step-number' }, String(i + 1)), s]))) } })
export const Modal = defineComponent({ name: 'KssModal', props: { open: Boolean, title: { type: String, default: 'Dialog' } }, emits: ['close'], setup(props, { slots, emit }) { return () => props.open ? h('div', { class: 'kss-overlay', onClick: (e: MouseEvent) => { if (e.target === e.currentTarget) emit('close') } }, [h('section', { class: 'kss-dialog', role: 'dialog', 'aria-modal': 'true', 'aria-label': props.title }, [h('header', props.title), slots.default?.(), h(Button, { variant: 'ghost', onClick: () => emit('close') }, { default: () => 'Close' })])]) : null } })
export const BottomSheet = defineComponent({ name: 'BottomSheet', extends: Modal, setup(props, ctx) { const render = Modal.setup?.(props as never, ctx as never); return () => props.open ? h('div', { class: 'kss-overlay', onClick: (e: MouseEvent) => { if (e.target === e.currentTarget) ctx.emit('close') } }, [h('section', { class: 'kss-dialog kss-bottom-sheet', role: 'dialog', 'aria-modal': 'true', 'aria-label': props.title }, [h('header', props.title), ctx.slots.default?.(), h(Button, { variant: 'ghost', onClick: () => ctx.emit('close') }, { default: () => 'Close' })])]) : (render as (() => VNode) | undefined)?.() } })
export const Drawer = defineComponent({ name: 'KssDrawer', extends: Modal, setup(props, ctx) { return () => props.open ? h('div', { class: 'kss-overlay', onClick: (e: MouseEvent) => { if (e.target === e.currentTarget) ctx.emit('close') } }, [h('section', { class: 'kss-dialog kss-drawer', role: 'dialog', 'aria-modal': 'true', 'aria-label': props.title }, [h('header', props.title), ctx.slots.default?.(), h(Button, { variant: 'ghost', onClick: () => ctx.emit('close') }, { default: () => 'Close' })])]) : null } })
export const ConfirmDialog = defineComponent({ name: 'ConfirmDialog', props: { open: Boolean, itemName: { type: String, default: '' }, title: { type: String, default: 'Please confirm' } }, emits: ['close', 'confirm'], setup(props, { emit }) { const typed = ref(''); return () => props.open ? h('div', { class: 'kss-overlay' }, [h('section', { class: 'kss-dialog', role: 'alertdialog', 'aria-modal': 'true', 'aria-label': props.title }, [h('h2', props.title), h('p', `This will remove ${props.itemName}.`), h(Input, { modelValue: typed.value, 'onUpdate:modelValue': (v: string) => typed.value = v, label: `Type ${props.itemName} to confirm` }), h('div', { class: 'kss-actions' }, [h(Button, { variant: 'ghost', onClick: () => emit('close') }, { default: () => 'Cancel' }), h(Button, { variant: 'danger', disabled: typed.value !== props.itemName, onClick: () => emit('confirm') }, { default: () => 'Remove' })])])]) : null } })
export const Toast = defineComponent({ name: 'KssToast', props: { message: String, undo: Function as PropType<(() => void) | undefined> }, setup(props) { return () => h('div', { class: 'kss-toast', role: 'status', 'aria-live': 'polite' }, [props.message, props.undo ? h('button', { type: 'button', onClick: props.undo }, 'Undo') : null]) } })
export const Callout = defineComponent({ name: 'KssCallout', props: { tone: { type: String, default: 'info' }, title: String }, setup(props, { slots }) { return () => h('div', { class: `kss-callout kss-callout--${props.tone}`, role: props.tone === 'danger' ? 'alert' : 'status' }, [props.title ? h('strong', props.title) : null, slots.default?.()]) } })
export const EmptyState = defineComponent({ name: 'EmptyState', props: { title: { type: String, default: 'Nothing here yet' }, action: String }, emits: ['action'], setup(props, { emit }) { return () => h('div', { class: 'kss-empty' }, [h('div', { class: 'kss-empty-scene' }, [h(SunRays, { class: 'kss-sunrays' }), h('svg', { class: 'kss-empty-illustration', viewBox: '0 0 160 72', 'aria-hidden': 'true' }, [h('path', { class: 'kss-hill-back', d: 'M0 60 Q36 18 76 54 T160 44 V72 H0Z' }), h('path', { class: 'kss-hill-front', d: 'M0 65 Q42 40 78 62 T160 52 V72 H0Z' }), h('path', { class: 'kss-book', d: 'M51 44 Q65 39 80 47 Q95 39 109 44 V62 Q94 58 80 65 Q66 58 51 62Z' }), h('path', { class: 'kss-book-line', d: 'M80 47 V64 M57 49 Q67 47 74 51 M103 49 Q93 47 86 51' })])]), h('h3', props.title), props.action ? h(Button, { onClick: () => emit('action') }, { default: () => props.action }) : null]) } })
export const ConfettiLite = defineComponent({ name: 'ConfettiLite', props: { visible: Boolean }, setup(props) { return () => props.visible ? h('span', { class: 'kss-confetti-lite', 'aria-hidden': 'true' }, Array.from({ length: 16 }, (_, index) => h('i', { key: index, style: { '--confetti-index': index } }))) : null } })
export const BentoGrid = defineComponent({ name: 'BentoGrid', setup(_, { slots, attrs }) { return () => h('div', { ...attrs, class: cls('kss-bento-grid', attrs.class as string) }, slots.default?.()) } })
export const BentoCard = defineComponent({ name: 'BentoCard', props: { span: { type: Number, default: 1 } }, setup(props, { slots, attrs }) { return () => h('article', { ...attrs, class: cls('kss-bento-card', attrs.class as string), style: { ...attrs.style as object, '--bento-span': props.span } }, slots.default?.()) } })
export const RadialProgress = defineComponent({
  name: 'RadialProgress', props: { value: { type: Number, required: true }, max: { type: Number, default: 100 }, label: { type: String, required: true }, detail: String },
  setup(props) { return () => { const percent = Math.max(0, Math.min(100, props.value / Math.max(1, props.max) * 100)); return h('figure', { class: 'kss-radial-progress' }, [h('svg', { viewBox: '0 0 100 100', role: 'img', 'aria-label': `${props.label}: ${Math.round(percent)}%` }, [h('circle', { class: 'kss-radial-track', cx: '50', cy: '50', r: '42' }), h('circle', { class: 'kss-radial-value', cx: '50', cy: '50', r: '42', 'stroke-dasharray': `${percent * 2.64} 264` }), h('text', { x: '50', y: '54', 'text-anchor': 'middle' }, `${Math.round(percent)}%`)]), h('figcaption', [h('strong', props.label), props.detail ? h('small', props.detail) : null])]) } },
})
export const SparkBar = defineComponent({ name: 'SparkBar', props: { values: { type: Array as PropType<number[]>, default: () => [] }, label: { type: String, required: true } }, setup(props) { return () => { const max = Math.max(1, ...props.values); return h('figure', { class: 'kss-sparkbar' }, [h('svg', { viewBox: `0 0 ${Math.max(1, props.values.length) * 12} 36`, role: 'img', 'aria-label': props.label }, props.values.map((value, index) => h('rect', { key: index, x: index * 12 + 2, y: 34 - value / max * 30, width: 7, height: Math.max(2, value / max * 30), rx: 3 }))), h('figcaption', { class: 'sr-only' }, `${props.label}: ${props.values.join(', ')}`)]) } } })
export const HeatStrip = defineComponent({ name: 'HeatStrip', props: { values: { type: Array as PropType<number[]>, default: () => [] }, label: { type: String, required: true } }, setup(props) { return () => h('figure', { class: 'kss-heat-figure' }, [h('div', { class: 'kss-heat-strip', role: 'img', 'aria-label': props.label }, props.values.map((value, index) => h('span', { key: index, style: { '--heat-level': Math.max(0, Math.min(1, value)) }, title: `${props.label} ${index + 1}: ${Math.round(value * 100)}%`, 'aria-hidden': 'true' }))), h('figcaption', { class: 'sr-only' }, `${props.label}: ${props.values.map(value => `${Math.round(value * 100)}%`).join(', ')}`)]) } })
export const Timeline = defineComponent({ name: 'Timeline', props: { items: { type: Array as PropType<Array<{ title: string; detail?: string; date?: string }>>, default: () => [] }, label: { type: String, default: 'Timeline' } }, setup(props) { return () => h('ol', { class: 'kss-timeline', 'aria-label': props.label }, props.items.map((item, index) => h('li', { key: `${item.title}-${index}` }, [h('span', { class: 'kss-timeline-dot', 'aria-hidden': 'true' }), h('div', [item.date ? h('time', item.date) : null, h('strong', item.title), item.detail ? h('p', item.detail) : null])])))} })
export const Popover = defineComponent({ name: 'Popover', props: { label: { type: String, required: true } }, setup(props, { slots }) { return () => h('details', { class: 'kss-popover' }, [h('summary', props.label), h('div', { class: 'kss-popover-panel' }, slots.default?.())]) } })
export const SegmentedControl = defineComponent({ name: 'SegmentedControl', props: { modelValue: String, options: { type: Array as PropType<Array<string | { label: string; value: string }>>, default: () => [] }, label: { type: String, required: true } }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('div', { class: 'kss-segmented', role: 'group', 'aria-label': props.label }, props.options.map(option => { const value = typeof option === 'string' ? option : option.value; const label = typeof option === 'string' ? option : option.label; return h('button', { key: value, type: 'button', 'aria-pressed': props.modelValue === value, class: props.modelValue === value ? 'is-selected' : '', onClick: () => emit('update:modelValue', value) }, label) })) } })
export const Chips = defineComponent({ name: 'Chips', props: { modelValue: { type: Array as PropType<string[]>, default: () => [] }, options: { type: Array as PropType<string[]>, default: () => [] }, label: { type: String, required: true } }, emits: ['update:modelValue'], setup(props, { emit }) { return () => h('div', { class: 'kss-chips', role: 'group', 'aria-label': props.label }, props.options.map(option => { const selected = props.modelValue.includes(option); return h('button', { type: 'button', key: option, 'aria-pressed': selected, class: selected ? 'is-selected' : '', onClick: () => emit('update:modelValue', selected ? props.modelValue.filter(item => item !== option) : [...props.modelValue, option]) }, option) })) } })
export const FloatingLabelInput = defineComponent({ name: 'FloatingLabelInput', inheritAttrs: false, props: { modelValue: String, label: { type: String, required: true }, id: { type: String, required: true }, type: { type: String, default: 'text' } }, emits: ['update:modelValue'], setup(props, { emit, attrs }) { return () => h('label', { class: 'kss-floating-field', for: props.id }, [h('input', { ...attrs, id: props.id, class: 'kss-control', type: props.type, value: props.modelValue, placeholder: ' ', onInput: (event: Event) => emit('update:modelValue', (event.target as HTMLInputElement).value) }), h('span', props.label)]) } })
export const SpeedDial = defineComponent({ name: 'SpeedDial', props: { items: { type: Array as PropType<Array<{ label: string; value: string }>>, default: () => [] }, label: { type: String, default: 'Quick actions' } }, emits: ['select'], setup(props, { emit }) { const open = ref(false); return () => h('div', { class: 'kss-speed-dial' }, [open.value ? h('div', { class: 'kss-speed-dial-menu', role: 'group', 'aria-label': props.label }, props.items.map(item => h('button', { key: item.value, type: 'button', onClick: () => { emit('select', item.value); open.value = false } }, item.label))) : null, h('button', { type: 'button', class: 'kss-speed-dial-trigger', 'aria-label': props.label, 'aria-expanded': open.value, onClick: () => open.value = !open.value }, open.value ? '×' : '+')]) } })
export const TourCoachmark = defineComponent({ name: 'TourCoachmark', props: { title: { type: String, required: true }, detail: { type: String, required: true }, step: { type: Number, default: 1 }, total: { type: Number, default: 1 } }, emits: ['next', 'skip'], setup(props, { emit }) { return () => h('section', { class: 'kss-coachmark', role: 'dialog', 'aria-label': `Step ${props.step} of ${props.total}: ${props.title}` }, [h('span', `Step ${props.step} of ${props.total}`), h('h2', props.title), h('p', props.detail), h('div', { class: 'kss-actions' }, [h(Button, { variant: 'ghost', onClick: () => emit('skip') }, { default: () => 'Skip tour' }), h(Button, { onClick: () => emit('next') }, { default: () => props.step === props.total ? 'Finish' : 'Next' })])]) } })
export const AuroraBackground = defineComponent({ name: 'AuroraBackground', setup(_, { slots, attrs }) { return () => h('div', { ...attrs, class: cls('kss-aurora', attrs.class as string) }, slots.default?.()) } })
export { SunRays }
export const Skeleton = defineComponent({ name: 'KssSkeleton', props: { width: { type: String, default: '100%' } }, setup(props, { attrs }) { return () => h('span', { ...attrs, class: cls('kss-skeleton', attrs.class as string), style: { width: props.width }, 'aria-hidden': 'true' }) } })
export const Pagination = defineComponent({ name: 'KssPagination', props: { page: { type: Number, default: 1 }, pages: { type: Number, default: 1 } }, emits: ['update:page'], setup(props, { emit }) { return () => h('nav', { class: 'kss-pagination', 'aria-label': 'Pages' }, [h(Button, { variant: 'secondary', disabled: props.page <= 1, onClick: () => emit('update:page', props.page - 1) }, { default: () => 'Previous' }), h('span', `Page ${props.page} of ${props.pages}`), h(Button, { variant: 'secondary', disabled: props.page >= props.pages, onClick: () => emit('update:page', props.page + 1) }, { default: () => 'Next' })]) } })
export const Breadcrumb = defineComponent({ name: 'KssBreadcrumb', props: { items: { type: Array as PropType<Array<{ label: string; href?: string }>>, default: () => [] } }, setup(props) { return () => h('nav', { 'aria-label': 'Breadcrumb' }, h('ol', { class: 'kss-breadcrumb' }, props.items.map((i, n) => h('li', { key: `${n}-${i.label}` }, i.href && n < props.items.length - 1 ? h('a', { href: i.href }, i.label) : h('span', { 'aria-current': n === props.items.length - 1 ? 'page' : undefined }, i.label))))) } })
export const Avatar = defineComponent({ name: 'KssAvatar', props: { name: { type: String, default: 'User' }, src: String }, setup(props) { return () => h('span', { class: 'kss-avatar', role: 'img', 'aria-label': props.name }, props.src ? h('img', { src: props.src, alt: '' }) : props.name.split(/\s+/).slice(0, 2).map(p => p[0]?.toUpperCase()).join('')) } })
export const FileUpload = defineComponent({
  name: 'KssFileUpload',
  props: { queued: Boolean },
  emits: ['change', 'progress'],
  setup(props, { emit }) {
    const compressing = ref(false)
    const chooseFile = async (event: Event) => {
      const file = (event.target as HTMLInputElement).files?.[0]
      if (!file) return
      if (!file.type.startsWith('image/')) { emit('change', file); return }
      compressing.value = true
      try {
        const { default: imageCompression } = await import('browser-image-compression')
        const compressed = await imageCompression(file, { maxSizeMB: 1, maxWidthOrHeight: 1600, useWebWorker: true, onProgress: (percent: number) => emit('progress', percent) })
        emit('change', compressed)
      } finally { compressing.value = false }
    }
    return () => h('label', { class: 'kss-upload' }, [h('span', compressing.value ? 'Preparing photo…' : 'Choose a photo or document'), h('input', { type: 'file', accept: 'image/*,application/pdf', capture: 'environment', disabled: compressing.value, onChange: chooseFile }), props.queued ? h(StatusPill, { label: 'Waiting to upload', tone: 'warning' }) : null])
  },
})
export const HelpTip = defineComponent({ name: 'HelpTip', props: { text: { type: String, required: true } }, setup(props) { const open = ref(false); return () => h('span', { class: 'kss-help' }, [h('button', { type: 'button', 'aria-label': 'Help', 'aria-expanded': open.value, onClick: () => open.value = !open.value }, '?'), open.value ? h('span', { role: 'tooltip' }, props.text) : null]) } })
export const Tooltip = HelpTip
export const PinPad = defineComponent({ name: 'PinPad', props: { modelValue: String, length: { type: Number, default: 4 } }, emits: ['update:modelValue', 'submit'], setup(props, { emit }) { return () => h('div', { class: 'kss-pinpad', role: 'group', 'aria-label': 'PIN keypad' }, [...Array.from({ length: 9 }, (_, i) => i + 1), 'clear', 0, 'enter'].map(key => {
  const label = key === 'clear' ? 'Clear' : key === 'enter' ? 'Enter' : String(key)
  return h('button', { type: 'button', 'aria-label': key === 'clear' ? 'Clear PIN' : key === 'enter' ? 'Enter PIN' : `Digit ${key}`, onClick: () => {
    if (key === 'clear') emit('update:modelValue', '')
    else if (key === 'enter') emit('submit')
    else if ((props.modelValue || '').length < props.length) emit('update:modelValue', `${props.modelValue || ''}${key}`)
  } }, label)
})) } })

export type TableColumn = { key: string; label: string }
export type TableSavedView = { name: string; hiddenColumns: string[]; density?: 'comfortable' | 'compact' }
export const DataTable = defineComponent({
  name: 'KssDataTable',
  props: {
    rows: { type: Array as PropType<Array<Record<string, unknown>>>, default: () => [] },
    columns: { type: Array as PropType<TableColumn[]>, default: () => [] },
    search: Boolean,
    density: { type: String as PropType<'comfortable' | 'compact'>, default: 'comfortable' },
    savedViews: { type: Array as PropType<TableSavedView[]>, default: () => [] },
  },
  emits: ['row-action', 'selection', 'bulk-action', 'save-view'],
  setup(props, { emit }) {
    const query = ref('')
    const sortKey = ref('')
    const ascending = ref(true)
    const selected = ref<string[]>([])
    const hiddenColumns = ref<string[]>([])
    const filterKey = ref('')
    const filterValue = ref('')
    const expandedId = ref('')
    const scrollTop = ref(0)
    const virtual = computed(() => visibleRows.value.length > 500)
    const rowStart = computed(() => virtual.value ? Math.max(0, Math.floor(scrollTop.value / 48) - 5) : 0)
    const rowEnd = computed(() => virtual.value ? Math.min(visibleRows.value.length, rowStart.value + 35) : visibleRows.value.length)
    const renderedRows = computed(() => visibleRows.value.slice(rowStart.value, rowEnd.value))
    const visibleColumns = computed(() => props.columns.filter(column => !hiddenColumns.value.includes(column.key)))
    const filterOptions = computed(() => filterKey.value ? [...new Set(props.rows.map(row => String(row[filterKey.value] ?? '')))] : [])
    const visibleRows = computed(() => {
      let result = props.rows.filter(row => (!query.value || Object.values(row).some(value => String(value).toLowerCase().includes(query.value.toLowerCase()))) && (!filterValue.value || String(row[filterKey.value] ?? '') === filterValue.value))
      if (sortKey.value) result = [...result].sort((a, b) => String(a[sortKey.value] ?? '').localeCompare(String(b[sortKey.value] ?? ''), undefined, { numeric: true }) * (ascending.value ? 1 : -1))
      return result
    })
    const exportCsv = () => {
      const csv = [visibleColumns.value.map(column => column.label).join(','), ...visibleRows.value.map(row => visibleColumns.value.map(column => `"${String(row[column.key] ?? '').replaceAll('"', '""')}"`).join(','))].join('\n')
      const anchor = document.createElement('a')
      anchor.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }))
      anchor.download = 'koreng-list.csv'
      anchor.click()
      URL.revokeObjectURL(anchor.href)
    }
    const toggleAll = (event: Event) => {
      selected.value = (event.target as HTMLInputElement).checked ? visibleRows.value.map(row => String(row.id ?? '')) : []
      emit('selection', selected.value)
    }
    const toggleRow = (event: Event, row: Record<string, unknown>) => {
      const id = String(row.id ?? '')
      selected.value = (event.target as HTMLInputElement).checked ? [...selected.value, id] : selected.value.filter(value => value !== id)
      emit('selection', selected.value)
    }
    const toggleSort = (key: string) => {
      if (sortKey.value === key) ascending.value = !ascending.value
      else { sortKey.value = key; ascending.value = true }
    }
    return () => h('div', { class: `kss-table-wrap kss-table-wrap--${props.density}` }, [
      props.search ? h('input', { class: 'kss-control kss-table-search', placeholder: 'Search this list', 'aria-label': 'Search this list', value: query.value, onInput: (event: Event) => query.value = (event.target as HTMLInputElement).value }) : null,
      h('div', { class: 'kss-table-tools' }, [
        h('label', ['Filter by ', h('select', { class: 'kss-control', 'aria-label': 'Filter column', value: filterKey.value, onChange: (event: Event) => { filterKey.value = (event.target as HTMLSelectElement).value; filterValue.value = '' } }, [h('option', { value: '' }, 'Choose column'), ...props.columns.map(column => h('option', { value: column.key }, column.label))])]),
        filterKey.value ? h('select', { class: 'kss-control', 'aria-label': 'Filter value', value: filterValue.value, onChange: (event: Event) => filterValue.value = (event.target as HTMLSelectElement).value }, [h('option', { value: '' }, 'All values'), ...filterOptions.value.map(option => h('option', { value: option }, option))]) : null,
        h('details', { class: 'kss-column-toggle' }, [h('summary', 'Choose columns'), ...props.columns.map(column => h('label', [h('input', { type: 'checkbox', checked: !hiddenColumns.value.includes(column.key), onChange: (event: Event) => { hiddenColumns.value = (event.target as HTMLInputElement).checked ? hiddenColumns.value.filter(key => key !== column.key) : [...hiddenColumns.value, column.key] } }), column.label]))]),
        props.savedViews.length ? h('select', { class: 'kss-control', 'aria-label': 'Saved views', onChange: (event: Event) => { const view = props.savedViews.find(item => item.name === (event.target as HTMLSelectElement).value); if (view) hiddenColumns.value = [...view.hiddenColumns] } }, [h('option', { value: '' }, 'Saved views'), ...props.savedViews.map(view => h('option', { value: view.name }, view.name))]) : null,
        h('button', { class: 'kss-save-view', type: 'button', onClick: () => emit('save-view', { name: 'Current view', hiddenColumns: [...hiddenColumns.value], density: props.density }) }, 'Save view'),
        selected.value.length ? h('button', { class: 'kss-button kss-button--secondary', type: 'button', onClick: () => emit('bulk-action', selected.value) }, `Action for ${selected.value.length} selected`) : null,
        h('button', { class: 'kss-export', type: 'button', onClick: exportCsv }, 'Download CSV'),
      ]),
      h('div', { class: 'kss-table-scroll', style: virtual.value ? { maxHeight: '60vh', overflow: 'auto' } : undefined, onScroll: (event: Event) => scrollTop.value = (event.target as HTMLElement).scrollTop }, [h('table', { class: 'kss-table' }, [
        h('thead', h('tr', [
          h('th', h('input', { type: 'checkbox', 'aria-label': 'Select all rows', onChange: toggleAll })),
          ...visibleColumns.value.map(column => h('th', { key: column.key }, h('button', { type: 'button', onClick: () => toggleSort(column.key) }, `${column.label}${sortKey.value === column.key ? (ascending.value ? ' ↑' : ' ↓') : ''}`))),
          h('th', 'Actions'),
        ])),
          h('tbody', [virtual.value && rowStart.value ? h('tr', { 'aria-hidden': 'true' }, [h('td', { colspan: visibleColumns.value.length + 2, style: { height: `${rowStart.value * 48}px`, padding: 0 } })]) : null, ...renderedRows.value.flatMap((row, index) => {
            const id = String(row.id ?? index + rowStart.value)
            const nodes = [h('tr', { key: id, style: virtual.value ? { height: '48px' } : undefined }, [
          h('td', h('input', { type: 'checkbox', 'aria-label': `Select row ${index + 1}`, checked: selected.value.includes(String(row.id ?? '')), onChange: (event: Event) => toggleRow(event, row) })),
          ...visibleColumns.value.map(column => h('td', String(row[column.key] ?? '—'))),
          h('td', h('button', { type: 'button', 'aria-expanded': expandedId.value === id, onClick: () => { expandedId.value = expandedId.value === id ? '' : id; emit('row-action', row) } }, expandedId.value === id ? 'Close details' : 'Open')),
            ])]
            if (expandedId.value === id) nodes.push(h('tr', { key: `${id}-expanded`, class: 'kss-table-expanded' }, [h('td', { colspan: visibleColumns.value.length + 2 }, h('div', { class: 'kss-table-expanded-content' }, visibleColumns.value.map(column => h('p', [h('strong', `${column.label}: `), String(row[column.key] ?? '—')]))))]))
            return nodes
          }), virtual.value && rowEnd.value < visibleRows.value.length ? h('tr', { 'aria-hidden': 'true' }, [h('td', { colspan: visibleColumns.value.length + 2, style: { height: `${(visibleRows.value.length - rowEnd.value) * 48}px`, padding: 0 } })]) : null]),
      ])]),
      h('div', { class: 'kss-table-cards' }, renderedRows.value.map((row, index) => h(Card, { key: String(row.id ?? index) }, { default: () => visibleColumns.value.map(column => h('p', [h('strong', `${column.label}: `), String(row[column.key] ?? '—')])) }))),
    ])
  },
})
export const ConflictCard = defineComponent({ name: 'ConflictCard', props: { title: { type: String, default: 'This item changed elsewhere' }, detail: String }, emits: ['keep-mine', 'use-latest'], setup(props, { emit }) { return () => h(Card, {}, { default: () => [h('h3', props.title), h('p', props.detail || 'Choose which version you want to keep.'), h('div', { class: 'kss-actions' }, [h(Button, { variant: 'secondary', onClick: () => emit('keep-mine') }, { default: () => 'Keep my version' }), h(Button, { onClick: () => emit('use-latest') }, { default: () => 'Use latest' })])] }) } })
export const OfflineBanner = defineComponent({ name: 'OfflineBanner', props: { online: Boolean }, setup(props) { return () => !props.online ? h(Callout, { tone: 'warning' }, { default: () => 'You are offline. Your work is saved on this device.' }) : null } })
export const AppShell = defineComponent({ name: 'AppShell', setup(_, { slots }) { return () => h('div', { class: 'kss-app-shell' }, slots.default?.()) } })
export const SidebarNav = defineComponent({ name: 'SidebarNav', props: { items: { type: Array as PropType<string[]>, default: () => ['Home', 'Students', 'Classes', 'Fees', 'Settings'] } }, setup(props) { return () => h('aside', { class: 'kss-sidebar' }, [h('strong', 'Koreng SS'), h('nav', props.items.map(i => h('a', { href: '#', key: i }, i)))]) } })
export const TopBar = defineComponent({ name: 'TopBar', props: { title: { type: String, default: 'Welcome' } }, setup(props) { return () => h('header', { class: 'kss-topbar' }, [h('strong', props.title), h(SyncBadge, { state: navigator.onLine ? 'synced' : 'offline' })]) } })
export const BottomTabs = defineComponent({ name: 'BottomTabs', props: { tabs: { type: Array as PropType<string[]>, default: () => ['Home','Classes','More'] } }, setup(props) { return () => h('nav', { class: 'kss-bottom-tabs', 'aria-label': 'Main navigation' }, props.tabs.map(t => h('a', { href: '#', key: t }, t))) } })
export const InstallPrompt = defineComponent({ name: 'InstallPrompt', props: { visible: Boolean }, emits: ['install', 'dismiss'], setup(props, { emit }) { return () => props.visible ? h(Callout, { title: 'Use Koreng SS like an app' }, { default: () => h('div', { class: 'kss-actions' }, [h(Button, { onClick: () => emit('install') }, { default: () => 'Install app' }), h(Button, { variant: 'ghost', onClick: () => emit('dismiss') }, { default: () => 'Not now' })]) }) : null } })
export const UpdatePrompt = defineComponent({ name: 'UpdatePrompt', props: { visible: Boolean }, emits: ['update', 'dismiss'], setup(props, { emit }) { return () => props.visible ? h(Callout, { title: 'A new version is ready' }, { default: () => h('div', { class: 'kss-actions' }, [h(Button, { onClick: () => emit('update') }, { default: () => 'Update now' }), h(Button, { variant: 'ghost', onClick: () => emit('dismiss') }, { default: () => 'Later' })]) }) : null } })
export const SyncBadge = defineComponent({
  name: 'SyncBadge',
  props: { state: { type: String, default: 'offline' }, count: { type: Number, default: 0 }, time: String },
  setup(props) {
    return () => {
      const labels: Record<string, string> = { offline: `Offline - ${props.count} waiting`, syncing: 'Syncing', synced: `Synced ${props.time || 'just now'}`, attention: `${props.count} items need help` }
      return h('span', { class: `kss-sync kss-sync--${props.state}`, role: 'status', 'aria-live': 'polite' }, [h('span', { 'aria-hidden': 'true' }, props.state === 'synced' ? '✓' : props.state === 'syncing' ? '◌' : '●'), labels[props.state] || labels.offline])
    }
  },
})




