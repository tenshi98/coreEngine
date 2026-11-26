# Atribución y procedencia de los datos geográficos de Chile

Archivos de este directorio: `comunas.geojson`, `regiones.geojson`, `bbox.json` (datos) y `geo-choropleth.js` (código).

## Fuente

- Autor de los datos: Biblioteca del Congreso Nacional de Chile (BCN), Mapas Vectoriales: <https://www.bcn.cl/siit/mapas_vectoriales/>.
- Descargas originales: `Comunas.zip` y `Regiones.zip` (shapefiles), según el `makefile` del repo origen.
- Copia intermedia usada: repo `Chile-GeoJSON-master` (carpeta `1INTEGRAR/Chile-GeoJSON-master/`: `comunas.geojson` y `Regional.geojson`), fecha de los archivos 2020-04-20. Ese repo **no incluye LICENSE**: se trata como datos públicos de la BCN y se atribuye a la BCN. Se cita: "Fuente: BCN".
- No se copió `regiones_edit.geojson`.

## Procesamiento

1. En el repo origen (`makefile`): `ogr2ogr -f GeoJSON -t_srs crs:84 -simplify 2000` desde el shapefile BCN, `underscore print --outfmt dense` y `sed` que recorta las coordenadas a 4 decimales.
2. Limpieza local con `jq` 1.7 (se quita la feature "Zona sin demarcar" con código 0, se dejan solo las propiedades necesarias y se añade `cut`). Ejecutar desde la raíz del proyecto; la salida es compacta (`-c`) y termina en salto de línea.

`comunas.geojson` (345 features; origen 346, se elimina `cod_comuna` 0; `cut` = `cod_comuna` con ceros a la izquierda a 5 dígitos):

```bash
I=1INTEGRAR/Chile-GeoJSON-master
jq -c '{type,features:[.features[]|select(.properties.cod_comuna!=0)|{type,properties:{cut:(.properties.cod_comuna|tostring|("00000"+.)|.[-5:]),cod_comuna:.properties.cod_comuna,codregion:.properties.codregion,Comuna:.properties.Comuna,Provincia:.properties.Provincia,Region:.properties.Region},geometry}]}' $I/comunas.geojson > comunas.geojson
```

`regiones.geojson` (16 features; origen 17, se elimina `codregion` 0; `cut` a 2 dígitos):

```bash
jq -c '{type,features:[.features[]|select(.properties.codregion!=0)|{type,properties:{cut:(.properties.codregion|tostring|("00"+.)|.[-2:]),codregion:.properties.codregion,Region:.properties.Region},geometry}]}' $I/Regional.geojson > regiones.geojson
```

`bbox.json` (345 claves `cut` en el orden de `comunas.geojson`; valor `[minLng,minLat,maxLng,maxLat]`):

```bash
jq -c 'reduce .features[] as $f ({}; .[$f.properties.cut]=([$f.geometry|..|arrays|select(length==2 and (.[0]|type)=="number")]|[(map(.[0])|min),(map(.[1])|min),(map(.[0])|max),(map(.[1])|max)]))' comunas.geojson > bbox.json
```

Reproducibilidad verificada (2026-11-18, jq 1.7): estos comandos regeneran los tres archivos **byte a byte** (sha256 idéntico):

| Archivo | Bytes | sha256 |
|---|---|---|
| `comunas.geojson` | 1.641.405 | `e4e3a2dec8581f890fe246d7a560fd70f7f9933dd4e01c5a8402974914a74369` |
| `regiones.geojson` | 1.452.962 | `6235c08f42a461c1e53588a1c0045739f3768778244c9f45d2bf400d5a0ed9a3` |
| `bbox.json` | 15.874 | `238b80a9e21b3591d00b59866af4eb632eabe967b1fadd8ed8e4733dd3daef8f` |

## Advertencia de uso

La geometría está **simplificada** (`ogr2ogr -simplify 2000`, datos de 2020, coordenadas a 4 decimales). Solo sirve para **ubicar un punto en una comuna** y para mapas coropléticos de visualización. No usar para límites legales, catastro, cálculo de superficies o distancias, ni para decisiones que exijan precisión cartográfica. Cerca de los límites entre comunas un punto puede caer en la comuna vecina o fuera de todo polígono. Los límites administrativos posteriores a 2020 no están reflejados.

## Código portado (MIT)

`geo-choropleth.js` y la lógica de ubicación de puntos portan código del proyecto `chile-geo` (carpeta `1INTEGRAR/chile-geo-main/`), licencia MIT:

```text
MIT License

Copyright (c) 2026 Eli-ezer Reuven Ramirez Ruiz

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

## Regeneración

1. Obtener el repo origen `Chile-GeoJSON-master` y ejecutar `make` (descarga `Comunas.zip`/`Regiones.zip` de la BCN y genera `comunas.geojson` y `Regional.geojson`; requiere `gdal-bin` y `underscore-cli`; `OGR_SIMPLIFY` por defecto 2000). Nota: el repo de referencia `chile-geo` regenera con `scripts/process.ts` usando Mapshaper (simplificación equivalente); es una vía alternativa y su salida puede no coincidir byte a byte.
2. Aplicar los tres comandos `jq` de la sección Procesamiento, en ese orden (`bbox.json` depende de `comunas.geojson`).
3. Si se descarga una versión BCN nueva, los hashes de la tabla cambian y deben actualizarse aquí.

## Anomalías conocidas

- **Paillaco / Ranco**: Paillaco (`14107`) viene con `Provincia: "Ranco"` en la BCN, aunque pertenece a la provincia de Valdivia (CUT provincia 141). Por eso `Provincia` no se propaga al resultado de ubicación; se deriva el CUT de provincia (3 dígitos) del `cut`.
- **Antártica (`12202`)**: comuna oficial sin polígono en la BCN; no está en `comunas.geojson` ni en `bbox.json` (345 comunas, no 346).
- **Cholchol (`09121`) y Alto Biobío (`08314`)**: presentes en la BCN y en los archivos (comunas creadas recientemente respecto a otras fuentes).
- **Zona sin demarcar**: entrada con código 0 en ambos orígenes; eliminada.
- **Ñuble**: la región `16` tiene 21 comunas con `cut` `16xxx`.
