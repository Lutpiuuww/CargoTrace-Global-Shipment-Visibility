# CargoTrace Business Rules

## Shipment Lifecycle

```text
CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
```

- Hanya transisi terdaftar yang boleh dilakukan.
- `DELIVERED` menjadi status terminal pada alur normal.
- Transisi ilegal ditolak.
- Status dan perubahan dicatat di tracking history serta audit log.

## Tracking Events

- Event historis tidak boleh ditimpa.
- Event wajib memiliki shipment, type, occurred_at, dan actor.
- Timeline selalu kronologis.
- Lokasi terbaru berasal dari event valid terbaru.

## ETA and Delay

- Shipment delayed jika ETA melewati expected arrival.
- Baseline severity: `LOW` 0-6 jam, `MEDIUM` >6-24 jam, `HIGH` >24 jam.
- Threshold dapat dikonfigurasi Administrator.
- Perhitungan harus deterministik dan dapat diuji.

## Exceptions

Types: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.

```text
OPEN -> INVESTIGATING -> RESOLVED
```

Exception wajib memiliki shipment, type, severity, description, detected_at, dan actor.

## Authorization

- Authorization ditegakkan di backend.
- Customer hanya mengakses shipment miliknya.
- Operator tidak mengelola permission inti administrator.
- Informasi internal sensitif tidak ditampilkan kepada customer.

## Auditability

Catat login penting, perubahan role, shipment, status transition, tracking event, exception, threshold, carrier, dan location.
