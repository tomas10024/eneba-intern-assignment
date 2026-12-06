import type { ReactNode } from 'react'

/*
 * Drawn covers (decision 152): a symbol for the game over a scene for its genre, all in our own simple shapes.
 * Symbols are drawn in a 100 by 100 box. Scenes fill the whole 100 by 140 cover.
 * "ink" is white, or almost black on light colours. "bg" is the cover's colour, for holes and cut lines.
 */

type Colors = { ink: string; bg: string }
type Drawing = (colors: Colors) => ReactNode

const range = (count: number) => Array.from({ length: count }, (_, index) => index)

// The same "random" points on every cover and every visit.
function points(count: number, seed: number) {
  let value = seed
  const next = () => {
    value = (value * 9301 + 49297) % 233280
    return value / 233280
  }
  return range(count).map(() => ({ x: next() * 100, y: next() * 140, size: next() }))
}
const stars = points(40, 7)
const squares = points(26, 3)

export const motifs: Record<string, Drawing> = {
  axe: ({ ink, bg }) => (
    <g transform="rotate(-20 50 50)">
      <rect x="44" y="10" width="8" height="84" rx="3" fill={ink} />
      <path d="M52 14 C68 8 86 16 90 34 C92 46 86 56 76 60 C72 50 64 44 52 42 Z" fill={ink} />
      <rect x="38" y="16" width="8" height="20" rx="2" fill={ink} />
      <path d="M58 22 C70 20 80 28 82 40" fill="none" stroke={bg} strokeWidth="2" strokeOpacity="0.6" />
      <rect x="44" y="72" width="8" height="3" fill={bg} />
      <rect x="44" y="80" width="8" height="3" fill={bg} />
    </g>
  ),
  ball: ({ ink, bg }) => (
    <g>
      <circle cx="50" cy="50" r="36" fill={ink} />
      <polygon points="50,36 63,46 58,61 42,61 37,46" fill={bg} />
      <g stroke={bg} strokeWidth="3">
        <line x1="50" y1="36" x2="50" y2="15" />
        <line x1="63" y1="46" x2="84" y2="40" />
        <line x1="58" y1="61" x2="70" y2="79" />
        <line x1="42" y1="61" x2="30" y2="79" />
        <line x1="37" y1="46" x2="16" y2="40" />
      </g>
    </g>
  ),
  biohazard: ({ ink, bg }) => (
    <g>
      {[-90, 30, 150].map((angle) => {
        const radians = (angle * Math.PI) / 180
        const at = (distance: number) => ({ x: 50 + Math.cos(radians) * distance, y: 52 + Math.sin(radians) * distance })
        return (
          <g key={angle}>
            <circle cx={at(18).x} cy={at(18).y} r="20" fill={ink} />
            <circle cx={at(25).x} cy={at(25).y} r="13" fill={bg} />
          </g>
        )
      })}
      <circle cx="50" cy="52" r="12" fill="none" stroke={ink} strokeWidth="4" />
      <circle cx="50" cy="52" r="6" fill={bg} />
    </g>
  ),
  car: ({ ink, bg }) => (
    <g>
      <path d="M6 66 L8 56 L26 50 L40 38 L64 38 L78 50 L92 54 L94 66 Z" fill={ink} />
      <path d="M42 42 L62 42 L72 51 L34 51 Z" fill={bg} />
      <line x1="52" y1="42" x2="52" y2="51" stroke={ink} strokeWidth="2" />
      {[26, 76].map((x) => (
        <g key={x}>
          <circle cx={x} cy="66" r="11" fill={bg} />
          <circle cx={x} cy="66" r="8" fill={ink} />
          <circle cx={x} cy="66" r="3" fill={bg} />
        </g>
      ))}
    </g>
  ),
  castle: ({ ink, bg }) => (
    <g fill={ink}>
      <rect x="28" y="50" width="44" height="38" />
      {[28, 38, 48, 58].map((x) => (
        <rect key={x} x={x + 2} y="44" width="6" height="7" />
      ))}
      <rect x="12" y="34" width="20" height="54" />
      <rect x="68" y="34" width="20" height="54" />
      <path d="M9 36 L22 10 L35 36 Z" />
      <path d="M65 36 L78 10 L91 36 Z" />
      <path d="M42 88 V74 a8 8 0 0 1 16 0 V88 Z" fill={bg} />
      <rect x="19" y="46" width="6" height="10" rx="3" fill={bg} />
      <rect x="75" y="46" width="6" height="10" rx="3" fill={bg} />
    </g>
  ),
  city: ({ ink, bg }) => (
    <g>
      {[
        [8, 52, 16, 38],
        [26, 30, 16, 60],
        [44, 44, 12, 46],
        [58, 18, 18, 72],
        [78, 46, 14, 44],
      ].map(([x, y, width, height]) => (
        <g key={x}>
          <rect x={x} y={y} width={width} height={height} fill={ink} />
          {range(Math.floor((height - 8) / 10)).map((row) => (
            <rect key={row} x={x + 4} y={y + 6 + row * 10} width={width - 8} height="3" fill={bg} />
          ))}
        </g>
      ))}
    </g>
  ),
  crosshair: ({ ink }) => (
    <g stroke={ink} strokeWidth="5" fill="none" strokeLinecap="round">
      <circle cx="50" cy="50" r="30" />
      <circle cx="50" cy="50" r="14" strokeWidth="3" />
      <line x1="50" y1="8" x2="50" y2="32" />
      <line x1="50" y1="68" x2="50" y2="92" />
      <line x1="8" y1="50" x2="32" y2="50" />
      <line x1="68" y1="50" x2="92" y2="50" />
      <circle cx="50" cy="50" r="2" fill={ink} />
    </g>
  ),
  crown: ({ ink, bg }) => (
    <g>
      <path d="M14 72 L18 30 L35 52 L50 22 L65 52 L82 30 L86 72 Z" fill={ink} />
      <rect x="14" y="74" width="72" height="12" rx="2" fill={ink} />
      {[18, 50, 82].map((x, index) => (
        <circle key={x} cx={x} cy={[28, 20, 28][index]} r="5" fill={ink} />
      ))}
      {[30, 50, 70].map((x) => (
        <circle key={x} cx={x} cy="80" r="3" fill={bg} />
      ))}
    </g>
  ),
  cup: ({ ink, bg }) => (
    <g>
      <path d="M22 34 H70 V68 a14 14 0 0 1 -14 14 H36 a14 14 0 0 1 -14 -14 Z" fill={ink} />
      <path d="M70 42 a12 12 0 0 1 0 24" fill="none" stroke={ink} strokeWidth="6" />
      <path d="M50 34 L58 8 L66 10" fill="none" stroke={ink} strokeWidth="4" strokeLinecap="round" />
      <rect x="22" y="44" width="48" height="5" fill={bg} />
      <path d="M20 90 H72" stroke={ink} strokeWidth="5" strokeLinecap="round" />
    </g>
  ),
  diamond: ({ ink, bg }) => (
    <g>
      <path d="M50 8 L74 46 L50 92 L26 46 Z" fill={ink} />
      <path d="M26 46 H74 M50 8 L42 46 L50 92 M50 8 L58 46 L50 92" fill="none" stroke={bg} strokeWidth="2" />
    </g>
  ),
  dice: ({ ink, bg }) => (
    <g>
      <path d="M50 8 L86 29 L86 71 L50 92 L14 71 L14 29 Z" fill={ink} />
      <path d="M50 28 L70 62 L30 62 Z M50 8 L50 28 M86 29 L70 62 M14 29 L30 62 M30 62 L14 71 M70 62 L86 71 M30 62 L50 92 L70 62" fill="none" stroke={bg} strokeWidth="2.5" strokeLinejoin="round" />
      <circle cx="50" cy="49" r="4" fill={bg} />
    </g>
  ),
  dino: ({ ink, bg }) => (
    <g>
      <path
        d="M12 86 C20 74 26 66 32 60 C30 48 38 38 52 36 L60 20 C62 14 68 12 76 13 L90 18 L90 28 L80 30 L72 32 L76 38 L66 38 L64 46 C72 46 76 50 72 54 L64 52 C64 62 62 70 58 76 L62 88 L52 88 L50 78 L44 74 L42 88 L32 88 L34 72 C26 74 20 80 12 86 Z"
        fill={ink}
      />
      <circle cx="74" cy="20" r="2.5" fill={bg} />
      <path d="M80 26 L86 26" stroke={bg} strokeWidth="1.5" />
    </g>
  ),
  eye: ({ ink, bg }) => (
    <g>
      <path d="M6 50 Q50 10 94 50 Q50 90 6 50 Z" fill={ink} />
      <circle cx="50" cy="50" r="17" fill={bg} />
      <circle cx="50" cy="50" r="8" fill={ink} />
      <circle cx="55" cy="45" r="3" fill={bg} />
    </g>
  ),
  fish: ({ ink, bg }) => (
    <g>
      <path d="M12 50 Q40 18 72 50 Q40 82 12 50 Z" fill={ink} />
      <path d="M68 50 L92 30 L86 50 L92 70 Z" fill={ink} />
      <path d="M38 30 Q48 20 56 30 Z" fill={ink} />
      <circle cx="26" cy="46" r="3.5" fill={bg} />
      <path d="M40 38 Q46 50 40 62" fill="none" stroke={bg} strokeWidth="2.5" />
    </g>
  ),
  fist: ({ ink, bg }) => (
    <g fill={ink}>
      {[26, 39, 52, 65].map((x) => (
        <rect key={x} x={x} y="22" width="13" height="30" rx="6.5" />
      ))}
      <rect x="26" y="38" width="52" height="36" rx="10" />
      <rect x="16" y="52" width="38" height="13" rx="6.5" />
      <rect x="34" y="72" width="36" height="18" rx="3" />
      {[39, 52, 65].map((x) => (
        <line key={x} x1={x} y1="26" x2={x} y2="46" stroke={bg} strokeWidth="2" />
      ))}
      <line x1="20" y1="52" x2="50" y2="52" stroke={bg} strokeWidth="2" />
    </g>
  ),
  flag: ({ ink }) => (
    <g>
      <rect x="18" y="8" width="5" height="86" rx="2" fill={ink} />
      <path d="M23 12 Q50 4 84 14 V52 Q50 42 23 50 Z" fill={ink} fillOpacity="0.35" />
      {range(4).map((row) =>
        range(6).map((column) =>
          (row + column) % 2 === 0 ? <rect key={`${row}-${column}`} x={23 + column * 10.2} y={12 + row * 9.6} width="10.2" height="9.6" fill={ink} /> : null,
        ),
      )}
    </g>
  ),
  flame: ({ ink, bg }) => (
    <g>
      <path d="M50 6 C60 28 80 40 76 62 C74 80 62 92 50 92 C38 92 24 80 24 62 C24 46 34 40 38 26 C44 36 46 42 50 44 C54 32 52 18 50 6 Z" fill={ink} />
      <path d="M50 50 C56 60 64 66 62 76 C60 84 56 88 50 88 C44 88 38 84 38 76 C38 66 46 62 50 50 Z" fill={bg} />
    </g>
  ),
  flashlight: ({ ink }) => (
    <g transform="rotate(25 50 50)">
      <path d="M39 40 L61 40 L82 -4 L18 -4 Z" fill={ink} fillOpacity="0.3" />
      <path d="M36 38 H64 L58 54 H42 Z" fill={ink} />
      <rect x="42" y="54" width="16" height="40" rx="3" fill={ink} />
      <rect x="47" y="62" width="6" height="8" rx="2" fill={ink} fillOpacity="0.4" />
    </g>
  ),
  ghost: ({ ink, bg }) => (
    <g>
      <path d="M24 90 V44 a26 26 0 0 1 52 0 V90 l-8.6 -9 l-8.6 9 l-8.8 -9 l-8.8 9 l-8.6 -9 Z" fill={ink} />
      <ellipse cx="40" cy="46" rx="5" ry="7" fill={bg} />
      <ellipse cx="60" cy="46" rx="5" ry="7" fill={bg} />
      <ellipse cx="50" cy="64" rx="5" ry="6" fill={bg} />
    </g>
  ),
  gift: ({ ink, bg }) => (
    <g>
      <rect x="18" y="46" width="64" height="44" rx="2" fill={ink} />
      <rect x="13" y="34" width="74" height="14" rx="2" fill={ink} />
      <rect x="46" y="34" width="8" height="56" fill={bg} />
      <rect x="18" y="48" width="64" height="3" fill={bg} />
      <path d="M50 34 C38 16 22 22 30 32 Z M50 34 C62 16 78 22 70 32 Z" fill="none" stroke={ink} strokeWidth="5" strokeLinejoin="round" />
    </g>
  ),
  globe: ({ ink, bg }) => (
    <g>
      <circle cx="50" cy="50" r="38" fill={ink} />
      <g fill="none" stroke={bg} strokeWidth="2.5">
        <ellipse cx="50" cy="50" rx="16" ry="38" />
        <line x1="50" y1="12" x2="50" y2="88" />
        <line x1="12" y1="50" x2="88" y2="50" />
        <path d="M18 32 Q50 40 82 32 M18 68 Q50 60 82 68" />
      </g>
    </g>
  ),
  hammer: ({ ink, bg }) => (
    <g>
      <rect x="46" y="30" width="8" height="62" rx="2" fill={ink} />
      <path d="M18 12 H82 L88 24 L82 36 H18 L12 24 Z" fill={ink} />
      <rect x="44" y="12" width="12" height="24" fill={bg} fillOpacity="0.5" />
      {[60, 70, 80].map((y) => (
        <rect key={y} x="46" y={y} width="8" height="2.5" fill={bg} />
      ))}
    </g>
  ),
  hat: ({ ink, bg }) => (
    <g>
      <path d="M4 64 C20 76 80 76 96 64 C90 80 70 84 50 84 C30 84 10 80 4 64 Z" fill={ink} />
      <path d="M26 70 C24 46 30 26 40 28 C45 30 47 34 50 32 C53 34 55 30 60 28 C70 26 76 46 74 70 Z" fill={ink} />
      <path d="M26 60 C40 64 60 64 74 60 L75 66 C60 70 40 70 25 66 Z" fill={bg} />
    </g>
  ),
  heart: ({ ink, bg }) => (
    <g>
      <path d="M50 88 C20 66 10 50 10 36 C10 22 20 14 32 14 C40 14 46 18 50 26 C54 18 60 14 68 14 C80 14 90 22 90 36 C90 50 80 66 50 88 Z" fill={ink} />
      <path d="M50 26 L44 42 L56 54 L46 70 L50 88" fill="none" stroke={bg} strokeWidth="3" strokeLinejoin="round" />
    </g>
  ),
  hood: ({ ink }) => (
    <g>
      <path d="M50 6 C28 14 18 38 18 60 L10 94 H90 L82 60 C82 38 72 14 50 6 Z" fill={ink} />
      <path d="M50 30 C36 36 32 50 34 64 L50 78 L66 64 C68 50 64 36 50 30 Z" fill="#000" fillOpacity="0.8" />
      <path d="M50 6 L44 22 L50 30 L56 22 Z" fill="#000" fillOpacity="0.2" />
    </g>
  ),
  horns: ({ ink, bg }) => (
    <g>
      <path d="M32 58 C10 46 10 22 20 6 C22 26 34 38 46 44 Z" fill={ink} />
      <path d="M68 58 C90 46 90 22 80 6 C78 26 66 38 54 44 Z" fill={ink} />
      <path d="M50 38 C66 38 74 50 74 64 C74 80 62 92 50 92 C38 92 26 80 26 64 C26 50 34 38 50 38 Z" fill={ink} />
      <path d="M34 58 L46 64 L36 68 Z M66 58 L54 64 L64 68 Z" fill={bg} />
      <path d="M40 80 L45 76 L50 80 L55 76 L60 80" fill="none" stroke={bg} strokeWidth="2.5" />
    </g>
  ),
  katana: ({ ink, bg }) => (
    <g transform="rotate(35 50 50)">
      <path d="M50 2 C55 8 55 14 54 20 L54 64 H46 L46 12 Z" fill={ink} />
      <ellipse cx="50" cy="66" rx="12" ry="4" fill={ink} />
      <rect x="46" y="68" width="8" height="28" rx="2" fill={ink} />
      {[72, 79, 86].map((y) => (
        <path key={y} d={`M46 ${y} L54 ${y + 5} M54 ${y} L46 ${y + 5}`} stroke={bg} strokeWidth="1.5" />
      ))}
      <line x1="50" y1="14" x2="50" y2="62" stroke={bg} strokeWidth="1" strokeOpacity="0.6" />
    </g>
  ),
  mask: ({ ink, bg }) => (
    <g>
      <path d="M50 10 C74 10 84 28 84 48 C84 72 68 90 50 90 C32 90 16 72 16 48 C16 28 26 10 50 10 Z" fill={ink} />
      <ellipse cx="37" cy="48" rx="9" ry="12" fill={bg} />
      <ellipse cx="63" cy="48" rx="9" ry="12" fill={bg} />
      <path d="M44 74 Q50 78 56 74" fill="none" stroke={bg} strokeWidth="2.5" strokeLinecap="round" />
    </g>
  ),
  mountain: ({ ink, bg }) => (
    <g>
      <path d="M4 88 L38 28 L52 50 L64 34 L96 88 Z" fill={ink} />
      <path d="M38 28 L29 44 L35 41 L40 47 L45 40 L48 44 Z" fill={bg} fillOpacity="0.5" />
      <line x1="38" y1="28" x2="38" y2="8" stroke={ink} strokeWidth="2.5" />
      <path d="M38 8 L52 12 L38 17 Z" fill={ink} />
    </g>
  ),
  'neon-city': ({ ink }) => (
    <g fill="#000" fillOpacity="0.35" stroke={ink} strokeWidth="2.5" strokeLinejoin="round">
      <path d="M6 92 V58 H20 V40 H32 V92" />
      <path d="M32 92 V24 L42 14 L52 24 V92" />
      <path d="M52 92 V44 H66 V30 H78 V92" />
      <path d="M78 92 V54 H94 V92" />
      {[30, 40, 50, 60, 70, 80].map((y) => (
        <line key={y} x1="38" y1={y} x2="46" y2={y} strokeWidth="2" />
      ))}
      <line x1="2" y1="92" x2="98" y2="92" strokeWidth="3" />
    </g>
  ),
  pickaxe: ({ ink, bg }) => (
    <g transform="rotate(-20 50 50)">
      <rect x="46" y="22" width="8" height="74" rx="2" fill={ink} />
      <path d="M8 34 Q50 2 92 34 Q50 18 8 34 Z" fill={ink} />
      <rect x="42" y="16" width="16" height="14" rx="2" fill={ink} />
      <rect x="46" y="22" width="8" height="3" fill={bg} />
    </g>
  ),
  planet: ({ ink, bg }) => (
    <g>
      <g transform="rotate(-18 50 50)">
        <ellipse cx="50" cy="50" rx="44" ry="12" fill="none" stroke={ink} strokeWidth="4" strokeOpacity="0.5" />
      </g>
      <circle cx="50" cy="50" r="26" fill={ink} />
      <path d="M30 40 Q50 46 72 38 M28 56 Q50 62 74 54" fill="none" stroke={bg} strokeWidth="2.5" strokeOpacity="0.6" />
      <g transform="rotate(-18 50 50)">
        <path d="M6 50 A44 12 0 0 0 94 50" fill="none" stroke={ink} strokeWidth="4" />
      </g>
    </g>
  ),
  plane: ({ ink, bg }) => (
    <g>
      <path d="M50 4 C55 4 56 12 56 20 V68 L68 80 V88 L50 82 L32 88 V80 L44 68 V20 C44 12 45 4 50 4 Z" fill={ink} />
      <path d="M44 36 L6 58 V66 L44 54 Z M56 36 L94 58 V66 L56 54 Z" fill={ink} />
      <path d="M47 12 H53 L54 18 H46 Z" fill={bg} />
    </g>
  ),
  portal: ({ ink }) => (
    <g>
      <ellipse cx="50" cy="50" rx="34" ry="46" fill="none" stroke={ink} strokeWidth="3" strokeOpacity="0.4" />
      <ellipse cx="50" cy="50" rx="26" ry="38" fill="#000" fillOpacity="0.45" stroke={ink} strokeWidth="7" />
      <ellipse cx="50" cy="50" rx="14" ry="24" fill="none" stroke={ink} strokeWidth="2" strokeOpacity="0.5" />
    </g>
  ),
  ring: ({ ink, bg }) => (
    <g>
      <circle cx="50" cy="60" r="28" fill="none" stroke={ink} strokeWidth="9" />
      <path d="M40 30 L50 22 L60 30 Z" fill={ink} />
      <path d="M50 4 L64 18 L50 32 L36 18 Z" fill={ink} />
      <path d="M50 4 L50 32 M36 18 H64" stroke={bg} strokeWidth="1.5" />
    </g>
  ),
  ship: ({ ink, bg }) => (
    <g>
      <path d="M8 64 H92 L80 84 H20 Z" fill={ink} />
      <rect x="48" y="10" width="4" height="56" fill={ink} />
      <path d="M53 14 Q76 34 53 58 Z" fill={ink} />
      <path d="M47 20 Q28 38 47 58 Z" fill={ink} />
      <path d="M52 10 L64 13 L52 16 Z" fill={ink} />
      {[30, 44, 58, 72].map((x) => (
        <circle key={x} cx={x} cy="72" r="2.5" fill={bg} />
      ))}
    </g>
  ),
  shield: ({ ink }) => (
    <g>
      <path d="M50 6 L86 20 V48 C86 70 70 86 50 94 C30 86 14 70 14 48 V20 Z" fill={ink} />
      <path d="M50 6 L86 20 V48 C86 70 70 86 50 94 Z" fill="#000" fillOpacity="0.2" />
      <path d="M50 26 L68 34 V50 C68 62 60 70 50 76 C40 70 32 62 32 50 V34 Z" fill="none" stroke="#000" strokeOpacity="0.35" strokeWidth="3" />
    </g>
  ),
  skull: ({ ink, bg }) => (
    <g>
      <path d="M50 8 C74 8 86 26 86 44 C86 58 80 64 72 66 V82 H28 V66 C20 64 14 58 14 44 C14 26 26 8 50 8 Z" fill={ink} />
      <circle cx="35" cy="44" r="10" fill={bg} />
      <circle cx="65" cy="44" r="10" fill={bg} />
      <path d="M50 54 L44 64 H56 Z" fill={bg} />
      {[40, 50, 60].map((x) => (
        <line key={x} x1={x} y1="70" x2={x} y2="82" stroke={bg} strokeWidth="2.5" />
      ))}
    </g>
  ),
  snowflake: ({ ink }) => (
    <g stroke={ink} strokeWidth="5" strokeLinecap="round" fill="none">
      {range(6).map((index) => (
        <g key={index} transform={`rotate(${index * 60} 50 50)`}>
          <line x1="50" y1="50" x2="50" y2="8" />
          <path d="M40 16 L50 26 L60 16 M42 30 L50 38 L58 30" />
        </g>
      ))}
    </g>
  ),
  sprout: ({ ink }) => (
    <g fill={ink}>
      <path d="M50 88 V46" stroke={ink} strokeWidth="5" />
      <path d="M50 58 C28 58 16 46 16 28 C34 28 50 38 50 58 Z" />
      <path d="M50 48 C52 28 66 16 86 18 C86 36 72 48 50 48 Z" />
      <path d="M18 92 Q50 74 82 92 Z" />
    </g>
  ),
  star: ({ ink, bg }) => (
    <g>
      <polygon points="50,6 62,36 94,38 69,58 78,90 50,72 22,90 31,58 6,38 38,36" fill={ink} />
      <polygon points="50,30 56,44 70,45 59,54 63,68 50,60 37,68 41,54 30,45 44,44" fill={bg} fillOpacity="0.5" />
    </g>
  ),
  sword: ({ ink, bg }) => (
    <g>
      <path d="M50 2 L57 12 V62 H43 V12 Z" fill={ink} />
      <line x1="50" y1="10" x2="50" y2="60" stroke={bg} strokeWidth="2" />
      <rect x="26" y="62" width="48" height="7" rx="3.5" fill={ink} />
      <rect x="46" y="69" width="8" height="18" fill={ink} />
      <circle cx="50" cy="91" r="6" fill={ink} />
    </g>
  ),
  tree: ({ ink, bg }) => (
    <g fill={ink}>
      <path d="M44 92 C46 76 46 64 42 52 L50 56 L58 52 C54 64 54 76 56 92 Z" />
      <circle cx="30" cy="42" r="18" />
      <circle cx="70" cy="42" r="18" />
      <circle cx="50" cy="26" r="22" />
      <circle cx="50" cy="48" r="16" />
      <path d="M50 56 L40 44 M50 56 L62 42" stroke={bg} strokeWidth="2" strokeOpacity="0.6" />
    </g>
  ),
  truck: ({ ink, bg }) => (
    <g>
      <rect x="4" y="28" width="58" height="40" rx="2" fill={ink} />
      <path d="M64 68 V40 H80 L94 54 V68 Z" fill={ink} />
      <path d="M70 44 H79 L88 54 H70 Z" fill={bg} />
      {[18, 36, 80].map((x) => (
        <g key={x}>
          <circle cx={x} cy="72" r="9" fill={bg} />
          <circle cx={x} cy="72" r="6.5" fill={ink} />
        </g>
      ))}
    </g>
  ),
  web: ({ ink }) => (
    <g stroke={ink} strokeWidth="2.5" fill="none" strokeLinejoin="round">
      {range(8).map((index) => {
        const angle = (index * Math.PI) / 4
        return <line key={index} x1="50" y1="50" x2={50 + Math.cos(angle) * 46} y2={50 + Math.sin(angle) * 46} />
      })}
      {[12, 24, 36, 46].map((radius) => (
        <polygon
          key={radius}
          points={range(8)
            .map((index) => `${50 + Math.cos((index * Math.PI) / 4) * radius},${50 + Math.sin((index * Math.PI) / 4) * radius}`)
            .join(' ')}
        />
      ))}
    </g>
  ),
  wolf: ({ ink, bg }) => (
    <g>
      <path d="M50 92 L36 74 L22 64 L16 38 L12 6 L32 22 L42 18 H58 L68 22 L88 6 L84 38 L78 64 L64 74 Z" fill={ink} />
      <path d="M32 42 L45 48 L35 52 Z M68 42 L55 48 L65 52 Z" fill={bg} />
      <path d="M44 74 H56 L50 82 Z" fill={bg} />
      <path d="M20 14 L30 26 L22 30 Z M80 14 L70 26 L78 30 Z" fill={bg} fillOpacity="0.5" />
    </g>
  ),
}

/** Backgrounds, mostly one per genre. Faint, so the symbol and the title stay easy to see. */
export const scenes: Record<string, Drawing> = {
  fantasy: ({ ink }) => (
    <g>
      {stars.slice(0, 18).map((star, index) => (
        <circle key={index} cx={star.x} cy={star.y * 0.5} r={0.4 + star.size * 0.8} fill={ink} fillOpacity="0.5" />
      ))}
      <circle cx="82" cy="18" r="8" fill={ink} fillOpacity="0.25" />
      <path d="M0 140 V100 L16 84 L28 96 L46 70 L62 92 L76 80 L100 100 V140 Z" fill="#000" fillOpacity="0.25" />
    </g>
  ),
  burst: ({ ink }) => (
    <g fill={ink} fillOpacity="0.09">
      {range(12).map((index) => {
        const angle = (index * Math.PI) / 6
        const side = Math.PI / 24
        return <polygon key={index} points={`50,50 ${50 + Math.cos(angle - side) * 150},${50 + Math.sin(angle - side) * 150} ${50 + Math.cos(angle + side) * 150},${50 + Math.sin(angle + side) * 150}`} />
      })}
    </g>
  ),
  hills: ({ ink }) => (
    <g>
      <circle cx="76" cy="22" r="12" fill={ink} fillOpacity="0.2" />
      <path d="M0 140 V96 Q25 80 50 96 T100 90 V140 Z" fill="#000" fillOpacity="0.15" />
      <path d="M0 140 V112 Q30 98 60 112 T100 108 V140 Z" fill="#000" fillOpacity="0.2" />
    </g>
  ),
  radar: ({ ink }) => (
    <g fill="none" stroke={ink} strokeOpacity="0.15" strokeWidth="1">
      {[16, 32, 48, 64, 80].map((radius) => (
        <circle key={radius} cx="50" cy="50" r={radius} />
      ))}
      <line x1="50" y1="0" x2="50" y2="140" />
      <line x1="0" y1="50" x2="100" y2="50" />
    </g>
  ),
  forest: () => (
    <g fill="#000" fillOpacity="0.22">
      {range(9).map((index) => {
        const x = index * 13 - 4
        const height = 30 + ((index * 7) % 4) * 8
        return <polygon key={index} points={`${x},140 ${x + 8},${120 - height} ${x + 16},140`} />
      })}
    </g>
  ),
  map: ({ ink }) => (
    <g>
      <g stroke={ink} strokeOpacity="0.1" strokeWidth="1">
        {range(9).map((index) => (
          <line key={`v${index}`} x1={index * 12.5} y1="0" x2={index * 12.5} y2="140" />
        ))}
        {range(12).map((index) => (
          <line key={`h${index}`} x1="0" y1={index * 12.5} x2="100" y2={index * 12.5} />
        ))}
      </g>
      <path d="M6 128 C28 96 62 118 70 90 S88 70 94 20" fill="none" stroke={ink} strokeOpacity="0.3" strokeWidth="1.5" strokeDasharray="4 3" />
    </g>
  ),
  blueprint: ({ ink }) => (
    <g stroke={ink} fill="none">
      {range(11).map((index) => (
        <line key={`v${index}`} x1={index * 10} y1="0" x2={index * 10} y2="140" strokeOpacity={index % 5 === 0 ? 0.2 : 0.08} />
      ))}
      {range(15).map((index) => (
        <line key={`h${index}`} x1="0" y1={index * 10} x2="100" y2={index * 10} strokeOpacity={index % 5 === 0 ? 0.2 : 0.08} />
      ))}
    </g>
  ),
  road: ({ ink }) => (
    <g>
      <path d="M22 140 L46 86 H54 L78 140 Z" fill="#000" fillOpacity="0.25" />
      {[[48.5, 92, 3, 6], [48, 104, 4, 9], [47.5, 120, 5, 14]].map(([x, y, width, height]) => (
        <rect key={y} x={x} y={y} width={width} height={height} fill={ink} fillOpacity="0.4" />
      ))}
      {[18, 30, 72].map((y) => (
        <line key={y} x1="0" y1={y} x2={y === 72 ? 30 : 100} y2={y} stroke={ink} strokeOpacity="0.12" strokeWidth="2" />
      ))}
    </g>
  ),
  field: ({ ink }) => (
    <g fill="none" stroke={ink} strokeOpacity="0.2" strokeWidth="1.5">
      <rect x="6" y="6" width="88" height="128" />
      <line x1="6" y1="70" x2="94" y2="70" />
      <circle cx="50" cy="70" r="16" />
      <rect x="28" y="6" width="44" height="20" />
      <rect x="28" y="114" width="44" height="20" />
    </g>
  ),
  fog: ({ ink }) => (
    <g>
      <circle cx="76" cy="20" r="11" fill={ink} fillOpacity="0.25" />
      <path d="M8 140 V92 L4 80 M8 100 L18 88 L22 78 M8 108 L0 100" fill="none" stroke="#000" strokeOpacity="0.35" strokeWidth="3" strokeLinecap="round" />
      {[100, 116, 130].map((y, index) => (
        <ellipse key={y} cx={30 + index * 20} cy={y} rx="46" ry="6" fill={ink} fillOpacity="0.08" />
      ))}
    </g>
  ),
  pixels: ({ ink }) => (
    <g>
      {squares.map((square, index) => (
        <rect key={index} x={Math.floor(square.x / 8) * 8} y={Math.floor(square.y / 8) * 8} width="8" height="8" fill={index % 3 === 0 ? '#000' : ink} fillOpacity={index % 3 === 0 ? 0.15 : 0.1} />
      ))}
    </g>
  ),
  tiles: ({ ink }) => (
    <g fill={ink} fillOpacity="0.07">
      {range(5).map((column) => range(7).map((row) => ((column + row) % 2 === 0 ? <rect key={`${column}-${row}`} x={column * 20} y={row * 20} width="20" height="20" /> : null)))}
    </g>
  ),
  shine: ({ ink }) => (
    <g fill={ink}>
      <path d="M-10 70 L70 -10 H96 L-10 96 Z" fillOpacity="0.08" />
      <path d="M-10 110 L100 0 V12 L-10 122 Z" fillOpacity="0.06" />
      {[[80, 22], [18, 110], [86, 96]].map(([x, y]) => (
        <path key={x} d={`M${x} ${y - 6} L${x + 1.5} ${y - 1.5} L${x + 6} ${y} L${x + 1.5} ${y + 1.5} L${x} ${y + 6} L${x - 1.5} ${y + 1.5} L${x - 6} ${y} L${x - 1.5} ${y - 1.5} Z`} fillOpacity="0.35" />
      ))}
    </g>
  ),
  neon: ({ ink, bg }) => (
    <g>
      <circle cx="50" cy="40" r="28" fill={ink} fillOpacity="0.2" />
      {[44, 52, 60].map((y, index) => (
        <rect key={y} x="20" y={y} width="60" height={2 + index} fill={bg} />
      ))}
      <g stroke={ink} strokeOpacity="0.25" strokeWidth="1">
        {[96, 102, 110, 120, 134].map((y) => (
          <line key={y} x1="0" y1={y} x2="100" y2={y} />
        ))}
        {range(9).map((index) => (
          <line key={index} x1={50 + (index - 4) * 4} y1="96" x2={50 + (index - 4) * 30} y2="140" />
        ))}
      </g>
    </g>
  ),
  sea: ({ ink }) => (
    <g fill="none" stroke={ink} strokeOpacity="0.2" strokeWidth="1.5">
      {[96, 108, 120, 132].map((y) => (
        <path key={y} d={`M0 ${y} Q12.5 ${y - 5} 25 ${y} T50 ${y} T75 ${y} T100 ${y}`} />
      ))}
      <rect x="0" y="100" width="100" height="40" fill="#000" fillOpacity="0.15" stroke="none" />
    </g>
  ),
  space: ({ ink }) => (
    <g fill={ink}>
      {stars.map((star, index) => (
        <circle key={index} cx={star.x} cy={star.y} r={0.3 + star.size * 0.9} fillOpacity={0.25 + star.size * 0.4} />
      ))}
      <circle cx="16" cy="120" r="7" fillOpacity="0.15" />
    </g>
  ),
  sky: ({ ink }) => (
    <g fill={ink} fillOpacity="0.15">
      {[[20, 20], [74, 104], [14, 124]].map(([x, y]) => (
        <g key={x}>
          <ellipse cx={x} cy={y} rx="16" ry="5" />
          <ellipse cx={x + 4} cy={y - 4} rx="9" ry="6" />
        </g>
      ))}
    </g>
  ),
}

/** Almost black on light colours like Cyberpunk's yellow, white on everything else. */
export function inkFor(color: string) {
  const [red, green, blue] = [1, 3, 5].map((start) => {
    const value = parseInt(color.slice(start, start + 2), 16) / 255
    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4
  })
  return 0.2126 * red + 0.7152 * green + 0.0722 * blue > 0.4 ? '#141414' : '#ffffff'
}
