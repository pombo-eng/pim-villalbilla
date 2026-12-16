# PIM Villalbilla · web

Sitio web de PIM Villalbilla (Plataforma Independiente Municipal).

Sitio estático en un solo `index.html` (CSS y JS incluidos), más:

- `img/`, `fonts/`, `audio/`, `docs/`: recursos.
- `vendor/leaflet/`: Leaflet 1.9.4 (mapa de recursos, fondo OpenStreetMap).
- `enviar.php`: backend del formulario de propuestas (PHP `mail()`).

## Publicar

Subir el contenido de esta carpeta a la raíz del alojamiento. Requisitos:

- PHP 7.4 o superior con `mail()` activo.
- Buzones `info@pim-villalbilla.org` (destino) y `web@pim-villalbilla.org` (remitente).

## Probar en local

```bash
python3 -m http.server 8000
```

El formulario solo funciona en un servidor con PHP.
