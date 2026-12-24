# Demo-Video

Erzeugt das Demo-Video aus der echten App der lokalen Docker-Demo. Drehbuch, Gestaltung und Befehle: [docs/video-script.md](../docs/video-script.md).

| Datei        | Zweck                                                                            |
| ------------ | -------------------------------------------------------------------------------- |
| `record.mjs` | Ablauf beider Fassungen, Aufnahme (Chrome-Screencast) und Kodierung (VP9)        |
| `overlay.js` | Titelkarten, Untertitel, Mauszeiger und Hervorhebungen, nur während der Aufnahme |
| `v3.yaml`    | Version 3 der Beispiel-API, die im Video hochgeladen wird                        |

Ausgabe in `video/out/` (nicht im Repository).
