import { describe, it, expect, beforeEach, vi } from 'vitest'
import { getMetrics } from '@/lib/metrics'

const makeResponse = (body, ok = true) => ({
  ok,
  json: async () => body,
})

describe('getMetrics', () => {
  beforeEach(() => {
    vi.restoreAllMocks()
  })

  it('returns metrics for preset days', async () => {
    const monthly = { label: 'Monthly Sales', value: 70000 }
    const openDeals = { label: 'Open Deals', value: 50 }
    const active = { label: 'Active Accounts', value: 300 }
    const daily = { label: 'Daily Sales (7 days)', values: { '2026-02-03': 10000 } }

    const fetchMock = vi.fn()
    fetchMock
      .mockResolvedValueOnce(makeResponse(monthly))
      .mockResolvedValueOnce(makeResponse(openDeals))
      .mockResolvedValueOnce(makeResponse(active))
      .mockResolvedValueOnce(makeResponse(daily))

    global.fetch = fetchMock

    const data = await getMetrics({ useCustomDates: false, startDate: '', endDate: '', selectedDays: 7 })

    expect(data.monthlySales).toEqual(monthly)
    expect(data.openDeals).toEqual(openDeals)
    expect(data.activeAccounts).toEqual(active)
    expect(data.dailySales).toEqual(daily)
    expect(fetchMock).toHaveBeenCalledTimes(4)
  })

  it('includes start_date and end_date when useCustomDates=true', async () => {
    const monthly = { label: 'Monthly Sales', value: 30000 }
    const openDeals = { label: 'Open Deals', value: 20 }
    const active = { label: 'Active Accounts', value: 150 }
    const daily = { label: 'Daily Sales', values: { '2026-01-01': 5000 } }

    const fetchMock = vi.fn((url) => {
      // Ensure the URL contains start_date and end_date
      expect(url).toContain('start_date=2026-01-01')
      expect(url).toContain('end_date=2026-01-10')
      if (url.includes('/monthly-sales')) return Promise.resolve(makeResponse(monthly))
      if (url.includes('/open-deals')) return Promise.resolve(makeResponse(openDeals))
      if (url.includes('/active-accounts')) return Promise.resolve(makeResponse(active))
      if (url.includes('/daily-sales')) return Promise.resolve(makeResponse(daily))
      return Promise.resolve(makeResponse({}, false))
    })

    global.fetch = fetchMock

    const data = await getMetrics({ useCustomDates: true, startDate: '2026-01-01', endDate: '2026-01-10', selectedDays: 10 })

    expect(data.monthlySales).toEqual(monthly)
    expect(data.openDeals).toEqual(openDeals)
    expect(data.activeAccounts).toEqual(active)
    expect(data.dailySales).toEqual(daily)
  })

  it('throws when a response is not ok', async () => {
    const fetchMock = vi.fn()
    fetchMock
      .mockResolvedValueOnce(makeResponse({}, false))
      .mockResolvedValueOnce(makeResponse({}, true))
      .mockResolvedValueOnce(makeResponse({}, true))
      .mockResolvedValueOnce(makeResponse({}, true))

    global.fetch = fetchMock

    await expect(
      getMetrics({ useCustomDates: false, startDate: '', endDate: '', selectedDays: 7 }),
    ).rejects.toThrow('Failed to fetch metrics')
  })
})
