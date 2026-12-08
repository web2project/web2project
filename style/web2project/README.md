# style/web2project

This folder holds the images that web2Project and its add-on modules load:
priority and status icons, file-type icons, module icons and the like.
`w2PfindImage()` looks in the active theme (`style/bootstrap`) first and then
here, and some pages and add-ons link to `style/web2project/images/` directly,
so the images stay at this path.

The pages of the old web2project theme (header, footer, sign-in pages, CSS and
`overrides.php`) were removed in 5.1. The theme could no longer be selected:
`W2P_UISTYLE` in `base.php` fixes the theme to `bootstrap`.
