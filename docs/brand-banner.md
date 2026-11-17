# CargoTrace identity and panoramic banner

The header and login now use `public/images/cargotrace-logo.svg`; the standalone mark and SVG favicon use `public/images/cargotrace-mark.svg`. These are code-native vector assets, drawn as a cargo-box silhouette, a C-shaped route and a peach tracking endpoint, with a teal wordmark. No external logo template was used.

The dashboard banners use `public/images/cargotrace-panorama.webp`. The existing banner heights and fitting logic are unchanged. The original hero remains available for the login image. Animated transport overlays were removed from both customer and staff banners; global-map vehicle motion remains separate.

The panorama was edited with the built-in image generation tool from the original CargoTrace hero, then encoded as WebP for the website. Generation prompt:

> Preserve the same photorealistic blue coastal landscape, container ship, blue cargo truck and white aircraft concept. Recompose framing and subject placement so all three complete vehicles fit inside a short horizontal band in the right 65% of a panoramic website banner, with negative space on the left for existing text. Place the aircraft low near the distant horizon, ship at right-center, and truck including wheels on the far right. Keep realistic proportions. No text, logos, icons, borders or labels. The middle band must survive a shallow banner crop.

The image is anchored to the bottom of its useful scene using container-relative positioning, excluding the generated empty strip. A conflicting legacy crop override was removed. Browser previews at widths 1280 and 1920 verified all three vehicles and no empty strip while retaining the 200px test banner height. Banner container dimensions and application fitting logic have not been increased. Very narrow screens display a smaller scene so text remains readable.
