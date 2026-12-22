import {build} from 'esbuild';import {fileURLToPath} from 'node:url';
await build({entryPoints:[fileURLToPath(new URL('./entry.jsx',import.meta.url))],bundle:true,minify:true,format:'iife',target:['es2020'],define:{'process.env.NODE_ENV':'"production"'},outfile:fileURLToPath(new URL('../../piloto/assets/nice-avatar.js',import.meta.url)),legalComments:'eof'});
