import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { axe } from 'jest-axe'
import { Button, Checkbox, Input, PhoneInputValidated, StatusPill, Switch } from './components'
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

  it('keeps the rendered component catalogue free of axe violations', async () => {
    const wrapper = mount(Styleguide)
    const violations = (await axe(wrapper.element)).violations
    expect(violations.map(violation => ({ id: violation.id, targets: violation.nodes.map(node => node.target), help: violation.help }))).toEqual([])
    wrapper.unmount()
  })
})

