import { describe, expect, it } from 'vitest';
import { pageHref, parsePage, visiblePages } from './pagination';

describe('parsePage', () => {
  it('falls back to page 1 for missing or invalid values', () => {
    expect(parsePage(undefined)).toBe(1);
    expect(parsePage('')).toBe(1);
    expect(parsePage('abc')).toBe(1);
    expect(parsePage('0')).toBe(1);
    expect(parsePage('-3')).toBe(1);
  });

  it('reads the page number and caps very large values', () => {
    expect(parsePage('2')).toBe(2);
    expect(parsePage(['3', '4'])).toBe(3);
    expect(parsePage('999999')).toBe(1000);
  });
});

describe('pageHref', () => {
  it('leaves ?page off the first page', () => {
    expect(pageHref('/shop', 1)).toBe('/shop');
  });

  it('keeps the search term and drops empty values', () => {
    expect(pageHref('/shop', 2, { q: 'khanjar' })).toBe('/shop?q=khanjar&page=2');
    expect(pageHref('/shop', 2, { q: undefined })).toBe('/shop?page=2');
  });
});

describe('visiblePages', () => {
  it('lists every page when there are only a few', () => {
    expect(visiblePages(1, 3)).toEqual([1, 2, 3]);
  });

  it('collapses distant pages into gaps', () => {
    expect(visiblePages(6, 12)).toEqual([1, 'gap', 4, 5, 6, 7, 8, 'gap', 12]);
    expect(visiblePages(1, 10)).toEqual([1, 2, 3, 'gap', 10]);
  });
});
