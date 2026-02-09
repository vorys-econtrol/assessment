import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import SalesChart from '@/components/SalesChart.vue';

// Mock Chart.js
vi.mock('chart.js', () => ({
    Chart: { register: vi.fn() },
    CategoryScale: {},
    LinearScale: {},
    PointElement: {},
    LineElement: {},
    Title: {},
    Tooltip: {},
    Legend: {},
}));

// Mock vue-chartjs
vi.mock('vue-chartjs', () => ({
    Line: {
        name: 'Line',
        template: '<canvas></canvas>',
        props: ['data', 'options'],
    },
}));

describe('SalesChart.vue', () => {
    const mockChartData = {
        '2025-08-01': 5000,
        '2025-08-02': 6500,
        '2025-08-03': 5200,
        '2025-08-04': 7000,
        '2025-08-05': 6200,
    };

    describe('Component Rendering', () => {
        it('renders the sales chart container', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales (5 days)',
                    values: mockChartData,
                },
            });

            expect(wrapper.find('.sales-chart').exists()).toBe(true);
        });

        it('renders the header with title', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales (5 days)',
                    values: mockChartData,
                },
            });

            const header = wrapper.find('.sales-chart__header');
            expect(header.exists()).toBe(true);
            expect(header.text()).toContain('Daily Sales (5 days)');
        });

        it('renders the chart body', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                },
            });

            const body = wrapper.find('.sales-chart__body');
            expect(body.exists()).toBe(true);
        });
    });

    describe('Chart Data', () => {
        it('renders Line chart when not loading', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                    isLoading: false,
                },
            });

            const chartContainer = wrapper.find('.sales-chart__container');
            expect(chartContainer.exists()).toBe(true);
        });

        it('passes data to chart', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                },
            });

            const lineChart = wrapper.findComponent({ name: 'Line' });
            expect(lineChart.exists()).toBe(true);

            const data = lineChart.props('data');
            expect(data).toBeDefined();
            expect(data.datasets).toBeDefined();
            expect(data.labels).toBeDefined();
        });

        it('transforms date keys to formatted labels', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                },
            });

            const lineChart = wrapper.findComponent({ name: 'Line' });
            const data = lineChart.props('data');

            // Should have formatted labels like "Aug 01"
            expect(data.labels.length).toBe(5);
            expect(data.labels[0]).toMatch(/\w+ \d{1,2}/); // Month and day format
        });

        it('extracts numeric values from data', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                },
            });

            const lineChart = wrapper.findComponent({ name: 'Line' });
            const data = lineChart.props('data');

            const chartValues = data.datasets[0].data;
            expect(chartValues).toEqual([5000, 6500, 5200, 7000, 6200]);
        });
    });

    describe('Loading State', () => {
        it('shows skeleton loader when isLoading is true', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                    isLoading: true,
                },
            });

            const skeleton = wrapper.find('.sales-chart__skeleton');
            expect(skeleton.exists()).toBe(true);
        });

        it('hides chart container when isLoading is true', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                    isLoading: true,
                },
            });

            const container = wrapper.find('.sales-chart__container');
            expect(container.exists()).toBe(false);
        });

        it('shows chart container when isLoading is false', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                    isLoading: false,
                },
            });

            const container = wrapper.find('.sales-chart__container');
            expect(container.exists()).toBe(true);
        });

        it('defaults to not loading when isLoading prop not provided', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                },
            });

            const container = wrapper.find('.sales-chart__container');
            expect(container.exists()).toBe(true);
        });
    });

    describe('CSS Classes', () => {
        it('applies correct CSS classes to elements', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: mockChartData,
                },
            });

            expect(wrapper.find('.sales-chart').exists()).toBe(true);
            expect(wrapper.find('.sales-chart__header').exists()).toBe(true);
            expect(wrapper.find('.sales-chart__title').exists()).toBe(true);
            expect(wrapper.find('.sales-chart__body').exists()).toBe(true);
        });
    });

    describe('Empty Data Handling', () => {
        it('renders chart with empty data object', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: {},
                },
            });

            const lineChart = wrapper.findComponent({ name: 'Line' });
            const data = lineChart.props('data');

            expect(data.labels.length).toBe(0);
            expect(data.datasets[0].data.length).toBe(0);
        });

        it('renders with single data point', () => {
            const wrapper = mount(SalesChart, {
                props: {
                    label: 'Daily Sales',
                    values: { '2025-08-01': 5000 },
                },
            });

            const lineChart = wrapper.findComponent({ name: 'Line' });
            const data = lineChart.props('data');

            expect(data.labels.length).toBe(1);
            expect(data.datasets[0].data.length).toBe(1);
            expect(data.datasets[0].data[0]).toBe(5000);
        });
    });

    describe('Label Display', () => {
        it('displays the provided label', () => {
            const testLabel = 'Daily Sales (last 30 days)';
            const wrapper = mount(SalesChart, {
                props: {
                    label: testLabel,
                    values: mockChartData,
                },
            });

            expect(wrapper.text()).toContain(testLabel);
        });
    });
});
