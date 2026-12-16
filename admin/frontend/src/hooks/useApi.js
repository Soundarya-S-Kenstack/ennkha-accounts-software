import { useState, useEffect, useCallback, useRef } from 'react';
import { api } from '../api/client.js';

export function useApi(path, { immediate = true, deps = [] } = {}) {
  const [data, setData]       = useState(null);
  const [loading, setLoading] = useState(immediate);
  const [error, setError]     = useState(null);
  const pathRef = useRef(path);
  pathRef.current = path;

  const fetch = useCallback(async (overridePath) => {
    setLoading(true);
    setError(null);
    try {
      const res = await api.get(overridePath ?? pathRef.current);
      if (res) setData(res.data ?? res);
    } catch (e) {
      setError(e.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (immediate) fetch();
  }, [immediate, path, ...deps]);

  return { data, loading, error, refetch: fetch };
}

export function usePaginated(basePath, params = {}, { enabled = true } = {}) {
  const [page, setPage]       = useState(1);
  const [data, setData]       = useState([]);
  const [meta, setMeta]       = useState(null);
  const [loading, setLoading] = useState(enabled);
  const [error, setError]     = useState(null);

  const buildUrl = useCallback(() => {
    const qp = new URLSearchParams({ page, limit: 20, ...params });
    return `${basePath}?${qp}`;
  }, [basePath, page, JSON.stringify(params)]);

  const fetch = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await api.get(buildUrl());
      if (res) {
        setData(res.data ?? []);
        setMeta(res.meta ?? null);
      }
    } catch (e) {
      setError(e.message);
      setData([]);
    } finally {
      setLoading(false);
    }
  }, [buildUrl]);

  useEffect(() => {
    if (!enabled) { setLoading(false); return; }
    fetch();
  }, [fetch, enabled]);

  return { data, meta, loading, error, page, setPage, refetch: fetch };
}
