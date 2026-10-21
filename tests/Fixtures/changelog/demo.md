# Changelog Order Service: v1 → v2

**Urteil:** Blockieren – 2 Breaking Changes betreffen 1 Consumer  ·  Erstellt: 2026-10-21 12:34 UTC

## Breaking (3)
- **Pflicht-Parameter neu** – `GET /orders/{id} › param.header.x-tenant`
  An einer bestehenden Operation kommt ein neuer Query-, Header- oder Cookie-Parameter hinzu, der Pflicht ist. Betroffen: Mobile-App
- **Response-Feldtyp geändert** – `GET /orders/{id} › response.200.items[].price`
  Der Typ der Response oder eines Response-Felds hat sich geändert; eine reine Einengung ist kompatibel. Betroffen: Mobile-App
- **Response-Feld entfernt** – `GET /orders/{id} › response.200.note`
  Ein Feld der Response fehlt in der neuen Version, obwohl sein Elternobjekt weiter existiert. Betroffen: kein registrierter Consumer

## Potenziell breaking (2)
- **Enum-Wert neu (Response)** – `GET /orders › response.200[].status`
  Ein Response-Feld kann einen neuen Enum-Wert liefern; Clients mit erschöpfendem switch können daran scheitern. Betroffen: Web-Shop
- **Statuscode entfernt** – `GET /orders/{id} › response.404`
  Ein Statuscode einer weiterhin existierenden Operation entfällt. Betroffen: kein registrierter Consumer

## Kompatibel (1)
- **Parametertyp geändert** – `GET /orders › param.query.limit`
  Der Typ eines Parameters, des Request-Bodys oder eines Request-Felds hat sich geändert; eine reine Erweiterung ist kompatibel. Betroffen: Web-Shop
