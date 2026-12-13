import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { axe } from 'jest-axe'
import { Button, Checkbox, DataTable, HeatStrip, Input, PhoneInputValidated, RadialProgress, StatusPill, Switch } from './components'
import Styleguide from '../Styleguide.vue'

describe('portal design system components', () => {
  it('renders a named primary action with a comfortable target', () => {
    const wrapper = mount(Button, { slots: { default: 'Save marks' } })
    expect(wrapper.text()).toBe('Save marks')
    expect(wrapper.attributes('type')).toBe('button')
    expect(wrapper.classes()).toContain('kss-button--primary')
  })

  it('provides accessible labels for controls and non-colour status', async () => {
    const wrapper = mount({ components: { Input, Checkbox, Switch, StatusPill }, template: '<main><label for="name">Full name</label><Input id="name" aria-label="Full name" /><Checkbox label="I checked this record" /><Switch label="Boarding student" /><StatusPill label="Waiting to upload" tone="warning" /></main>' })
    expect((await axe(wrapper.element)).violations).toHaveLength(0)
    expect(wrapper.text()).toContain('Waiting to upload')
  })

  it('reports a plain-language error for an invalid Ugandan phone number', async () => {
    const wrapper = mount(PhoneInputValidated, { props: { modelValue: '123' } })
    expect(wrapper.text()).toContain('Please enter a phone number like 0772 123 456.')
  })

  it('renders accessible SVG summaries with text alternatives', () => {
    const wrapper = mount({ components: { RadialProgress, HeatStrip }, template: '<main><RadialProgress :value="3" :max="4" label="Term progress" /><HeatStrip :values="[0.5, 1]" label="Attendance by day" /></main>' })
    expect(wrapper.get('svg').attributes('aria-label')).toBe('Term progress: 75%')
    expect(wrapper.text()).toContain('Attendance by day: 50%, 100%')
  })

  it('supports compact tables, saved views, and inline row details', async () => {
    const wrapper = mount(DataTable, { props: { density: 'compact', rows: [{ id: '1', name: 'Amina', class: 'S.2' }], columns: [{ key: 'name', label: 'Name' }, { key: 'class', label: 'Class' }], savedViews: [{ name: 'Names only', hiddenColumns: ['class'] }] } })
    expect(wrapper.classes()).toContain('kss-table-wrap--compact')
    await wrapper.get('tbody button').trigger('click')
    expect(wrapper.get('tbody button').attributes('aria-expanded')).toBe('true')
    expect(wrapper.text()).toContain('Amina')
    await wrapper.get('.kss-save-view').trigger('click')
    expect(wrapper.emitted('save-view')?.[0]?.[0]).toMatchObject({ name: 'Current view', density: 'compact' })
  })

  it('keeps the rendered component catalogue free of axe violations', async () => {
    const wrapper = mount(Styleguide)
    const violations = (await axe(wrapper.element)).violations
    expect(violations.map(violation => ({ id: violation.id, targets: violation.nodes.map(node => node.target), help: violation.help }))).toEqual([])
    wrapper.unmount()
  })
})

