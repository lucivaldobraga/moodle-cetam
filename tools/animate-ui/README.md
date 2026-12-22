# Animate UI in Portal EaD

This build enhances native Moodle controls; it does not own forms, navigation, completion or quiz state.

- @animate-ui/react 2.5.1 provides IconWrapper, useIconVariants and AnimateUIProvider.
- React/React DOM and Motion are isolated inside the compiled IIFE. They do not replace Moodle's JavaScript modules or the separate Nice Avatar bundle.
- Icons come from the pinned lucide-static package; icons.json contains only the selected local SVG bodies. No user-provided SVG or HTML is rendered.
- Pointer/focus/press listeners do not cancel native events. Icons have aria-hidden and buttons retain their original accessible names.
- AnimateUIProvider follows system reduced motion and the portal accessibility setting. CSS button motion is also disabled under these preferences.
- One MutationObserver tracks asynchronously added controls. Each mounted icon has a bounded root, cleaned up when its host leaves the DOM. No animation loop or network request is made by this bundle.

Build: npm ci followed by npm run build in this directory. The lock pins every version. The output is piloto/assets/platform-ui.js. Licenses are retained in piloto/assets/vendor/animate-ui/.

Visual language and theme live in platform-redesign.css and platform-theme.js. The latter reads the shared portal-theme preference, migrating portal-lesson-theme if present. Classroom, avatar and embedded activity controllers use the same value. The user's system theme is the default when no preference exists.

Apply on a tested Moodle instance with piloto/aplicar-redesign.php. It changes only marked additional HTML sections and updates the portal-shell cache version. Back up the previous additionalhtmlhead/additionalhtmlfooter and changed assets before applying. Restore both settings and assets to roll back.

Reference: https://animate-ui.com/docs/icons/get-started and the user-provided Figma Make export. The Figma reference was adapted to native Moodle components, with the existing institutional blue/green, Inter, real course data and permissions.
