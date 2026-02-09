import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import StatCard from '@/components/StatCard.vue';

describe('StatCard.vue', () => {
    describe('Component Rendering', () => {
        it('renders the stat card container', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test Label',
                    value: 100,
                },
            });

            expect(wrapper.find('.stat-card').exists()).toBe(true);
        });

        it('displays the label', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Monthly Sales',
                    value: 125000,
                },
            });

            expect(wrapper.text()).toContain('Monthly Sales');
        });

        it('displays the value', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Monthly Sales',
                    value: 125000,
                },
            });

            expect(wrapper.text()).toContain('125,000');
        });
    });

    describe('Number Formatting', () => {
        it('formats large numbers with commas', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Revenue',
                    value: 1000000,
                },
            });

            expect(wrapper.text()).toContain('1,000,000');
        });

        it('handles string values', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Status',
                    value: 'Active',
                },
            });

            expect(wrapper.text()).toContain('Active');
        });

        it('formats zero correctly', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Count',
                    value: 0,
                },
            });

            expect(wrapper.text()).toContain('0');
        });
    });

    describe('Loading State', () => {
        it('shows skeleton loader when isLoading is true', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test Label',
                    value: 100,
                    isLoading: true,
                },
            });

            const skeleton = wrapper.find('.stat-card__skeleton');
            expect(skeleton.exists()).toBe(true);
        });

        it('hides value when isLoading is true', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test Label',
                    value: 100,
                    isLoading: true,
                },
            });

            const value = wrapper.find('.stat-card__value');
            expect(value.exists()).toBe(false);
        });

        it('shows value when isLoading is false', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test Label',
                    value: 100,
                    isLoading: false,
                },
            });

            const value = wrapper.find('.stat-card__value');
            expect(value.exists()).toBe(true);
        });

        it('defaults to not loading when isLoading prop not provided', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test Label',
                    value: 100,
                },
            });

            const value = wrapper.find('.stat-card__value');
            expect(value.exists()).toBe(true);
        });
    });

    describe('CSS Classes', () => {
        it('applies stat-card class to container', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test',
                    value: 100,
                },
            });

            expect(wrapper.find('.stat-card').exists()).toBe(true);
        });

        it('applies stat-card__label class to label', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test Label',
                    value: 100,
                },
            });

            const label = wrapper.find('.stat-card__label');
            expect(label.exists()).toBe(true);
            expect(label.text()).toBe('Test Label');
        });

        it('applies stat-card__value class to value', () => {
            const wrapper = mount(StatCard, {
                props: {
                    label: 'Test',
                    value: 100,
                },
            });

            const value = wrapper.find('.stat-card__value');
            expect(value.exists()).toBe(true);
        });
    });
});
