import {build} from 'esbuild';
import {fileURLToPath} from 'node:url';
import {dirname,resolve} from 'node:path';
const dir=dirname(fileURLToPath(import.meta.url));
await build({entryPoints:[resolve(dir,'entry.jsx')],outfile:resolve(dir,'../../piloto/assets/platform-ui.js'),bundle:true,minify:true,format:'iife',target:['es2020'],define:{'process.env.NODE_ENV':'"production"'},legalComments:'eof',metafile:true}).then(r=>console.log('Animate UI bundle built',Object.keys(r.metafile.inputs).length,'modules'));
