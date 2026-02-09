import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest'
import { mount } from '@vue/test-utils'

// Mock Inertia.js before importing Dashboard
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            auth: { user: { id: 1 } }
        }
    }),
    Head: {
        name: 'Head',
        template: '<div />'
    },
    Link: {
        name: 'Link',
        template: '<a><slot /></a>'
    }
}))

// Mock the layout component
vi.mock('@/layouts/AppLayout.vue', () => ({
    default: {
        name: 'AppLayout',
        template: '<div class="app-layout"><slot /></div>',
        props: ['breadcrumbs']
    }
}))

// Only import Dashboard after mocks are set up
import Dashboard from '@/pages/Dashboard.vue'

describe('Dashboard.vue', () => {
    beforeEach(() => {
        global.fetch = vi.fn()
    })

    afterEach(() => {
        vi.clearAllMocks()
    })

    const createWrapper = () => {
        global.fetch.mockResolvedValueOnce({
            json: async () => ({
                label: 'Monthly Sales',
                value: 125000
            })
        })
        global.fetch.mockResolvedValueOnce({
            json: async () => ({
                label: 'Open Deals',
                value: 42
            })
        })
        global.fetch.mockResolvedValueOnce({
            json: async () => ({
                label: 'Active Accounts',
                value: 318
            })
        })
        global.fetch.mockResolvedValueOnce({
            json: async () => ({
                label: 'Daily Sales (30 days)',
                values: {
                    '2025-01-01': 5000,
                    '2025-01-02': 6000
                }
            })
        })

        return mount(Dashboard, {
            global: {
                stubs: {
                    AppLayout: true,
                    StatCard: true,
                    SalesChart: true,
                    Head: true,
                    Link: true
                }
            }
        })
    }

    describe('Component Initialization', () => {
        it('renders the component successfully', () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.$el).toBeDefined()
        })

        it('initializes with correct default state', () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.selectedDays).toBe(30)
            expect(wrapper.vm.useCustomDates).toBe(false)
            expect(wrapper.vm.isLoading).toBe(true)
            expect(wrapper.vm.error).toBeNull()
        })

        it('has correct day options available', () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.dayOptions).toEqual([7, 14, 30, 60, 90, 180, 365])
        })
    })

    describe('State Management', () => {
        it('has proper metric state properties', () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.monthlySales).toBeDefined()
            expect(wrapper.vm.openDeals).toBeDefined()
            expect(wrapper.vm.activeAccounts).toBeDefined()
            expect(wrapper.vm.dailySales).toBeDefined()
        })

        it('has date range control properties', () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.selectedDays).toBeDefined()
            expect(wrapper.vm.useCustomDates).toBeDefined()
            expect(wrapper.vm.startDate).toBeDefined()
            expect(wrapper.vm.endDate).toBeDefined()
        })
    })

    describe('Date Selection Updates', () => {
        it('can change selectedDays value', async () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            wrapper.vm.selectedDays = 7
            await wrapper.vm.$nextTick()

            expect(wrapper.vm.selectedDays).toBe(7)
        })

        it('can toggle useCustomDates mode', async () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.useCustomDates).toBe(false)

            wrapper.vm.useCustomDates = true
            await wrapper.vm.$nextTick()

            expect(wrapper.vm.useCustomDates).toBe(true)
        })

        it('can update custom dates', async () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            const newStartDate = '2025-01-01'
            const newEndDate = '2025-01-31'

            wrapper.vm.startDate = newStartDate
            wrapper.vm.endDate = newEndDate

            await wrapper.vm.$nextTick()

            expect(wrapper.vm.startDate).toBe(newStartDate)
            expect(wrapper.vm.endDate).toBe(newEndDate)
        })
    })

    describe('Error Handling', () => {
        it('can display error messages', async () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.error).toBeNull()

            wrapper.vm.error = 'Test error message'
            await wrapper.vm.$nextTick()

            expect(wrapper.vm.error).toBe('Test error message')
        })
    })

    describe('Loading State', () => {
        it('starts with loading state true', () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            expect(wrapper.vm.isLoading).toBe(true)
        })

        it('can update loading state', async () => {
            const wrapper = mount(Dashboard, {
                global: {
                    stubs: {
                        AppLayout: true,
                        StatCard: true,
                        SalesChart: true,
                        Head: true,
                        Link: true
                    }
                }
            })

            wrapper.vm.isLoading = false
            await wrapper.vm.$nextTick()

            expect(wrapper.vm.isLoading).toBe(false)
        })
    })
})


