// tests/k6/uji-otel.js (P11 slide 7): 20 VU, 1 menit, 20% ke /lambat
// dan sisanya campuran halaman (dengan sesi), halaman publik, dan API,
// supaya trace beberapa rute terlihat di Tempo dan dasbor SLO.
import http from "k6/http";
import { check, sleep } from "k6";
export const options = { vus: 20, duration: "1m" };
const RUTE_CEPAT = ["/", "/tamu", "/api/tamu"];
export default function () {
  const rute = Math.random() < 0.2
    ? "/lambat"
    : RUTE_CEPAT[Math.floor(Math.random() * RUTE_CEPAT.length)];
  const r = http.get(__ENV.URL + rute);
  check(r, { "status 200": (x) => x.status === 200 });
  sleep(1);
}
