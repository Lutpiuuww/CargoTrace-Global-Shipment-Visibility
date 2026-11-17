# Domain data dictionary

The migrations are authoritative. IDs are unsigned bigint primary keys. Foreign keys reference the named domain entity. Standard timestamps are `created_at` and `updated_at`, except the append-only audit record uses `created_at` only. Application timestamps are stored as UTC.

| Table | Core fields and types | Constraints / meaning |
|---|---|---|
| users | name/email/password strings; role string; is_active boolean | Unique email; hashed password; role cast to Administrator, Logistics Operator or Customer enum; secrets hidden in resources |
| carriers | name/code strings; is_active boolean | Unique code; approved name/code pair validated by CarrierRequest; deactivated rather than deleting history |
| locations | name/city/country strings; country_code char(2); latitude/longitude decimal(10,7); timezone string; is_active boolean | Unique name + country code; coordinate ranges and IANA timezone validated |
| shipments | shipment_number string; customer_id/carrier_id/origin_location_id/destination_location_id foreign keys; cargo_type string; weight/volume decimal(12,2); expected_departure_at/expected_arrival_at/eta_at datetime; status string; deleted_at timestamp | Unique shipment number; weight in kg, volume in m³; lifecycle validated; soft archive; customer and schedule indexes |
| shipment_items | shipment_id FK; description string; quantity unsigned integer; unit/SKU strings; declared_value decimal(14,2) | Per-line declared value currently IDR; cascades with shipment; item IDs retained on updates where supplied |
| tracking_events | shipment_id/created_by/location_id FKs; event_type string; occurred_at datetime; latitude/longitude decimal(10,7); description text; is_exception boolean | Chronological immutable event history; location/coordinate fallback; shipment + occurred_at index |
| shipment_exceptions | shipment_id/created_by/resolved_by FKs; type/severity/status strings; description text; detected_at/resolved_at datetime | OPEN → INVESTIGATING → RESOLVED; resolution actor/time recorded; shipment + status index |
| notifications | user_id FK; optional shipment_id FK; type/title strings; message text; read_at datetime | Recipient scoped; user + read_at index; deleted shipments excluded from visible feed |
| audit_logs | actor_id optional FK; action/auditable_type strings; auditable_id bigint; before_data/after_data JSON; ip_address; created_at timestamp | Polymorphic entity reference; no passwords or tokens in context; entity index |
| delay_settings | singleton id; low_max_hours/medium_max_hours numeric values | Administrator-configurable positive thresholds; medium must exceed low; updates audited |

Transport scenario extensions on shipments store transport_mode, is_demo, demo_route_points and vehicle/weather descriptors. These are illustrative reference fields, not a live telemetry contract. API map position is derived from valid recorded events or origin fallback. Sanctum personal_access_tokens, sessions, cache and jobs are framework support tables.
