import { useEffect, useState } from 'react';
import { api } from '../api/client.js';

export function useDistrictCodes() {
  const [districts, setDistricts] = useState([]);

  useEffect(() => {
    let active = true;
    api.get('/district-codes')
      .then(res => {
        if (active) setDistricts(res.data ?? []);
      })
      .catch(() => {
        if (active) setDistricts([]);
      });

    return () => {
      active = false;
    };
  }, []);

  return districts;
}
