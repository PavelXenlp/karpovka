html-to-image 1.11.13 (MIT), original distribution retained in this directory.

The certificate build removes the font-size rounding branch that otherwise floors CSS pixels and subtracts 0.1px. This keeps the font size identical to the live certificate. All other library code remains unchanged. The build checks the original branch before applying the patch. Source: https://github.com/bubkoo/html-to-image/tree/v1.11.13
