import Svg, { Circle, Ellipse, Path, Rect } from 'react-native-svg';

const paths = {
  menu: 'M3 5h14M3 10h18M3 15h12M3 20h18',
  profile:
    'M12 1.5a10.5 10.5 0 1 0 0 21 10.5 10.5 0 0 0 0-21M5 18c2.5-1 5-1.5 5-3.5-1.5-1.5-2-3-2-5.5 0-2.5 1.5-4 4-4s4 1.5 4 4c0 2.5-.5 4-2 5.5 0 2 2.5 2.5 5 3.5',
  chevron: 'm5 8.5 7 7 7-7',
  wallet: 'M3 5h15v4h3v8h-3v3H3zM21 9h-6a4 4 0 0 0 0 8h6M15.5 13h.1',
  request: 'M4 9V3h16v6M2 9h20v12H2zM2 9l10 7 10-7M8 6h8',
  phone: 'M5 3h4l2 5-2.500 2c1 2.500 3 4.500 5.500 5.500l2-2.500 5 2v4c0 1-1 2-2 2C10 21 3 14 3 5c0-1 1-2 2-2z',
  mail: 'M2 4.5h20v15H2zM2 5l10 8 10-8',
  calendar: 'M3 5h18v16H3zM3 10h18M8 2.500V6M16 2.500V6M13 14h4v3.500h-4z',
  pin: 'M12 22c5-6 7.500-9.500 7.500-13a7.500 7.500 0 0 0-15 0c0 3.500 2.500 7 7.500 13zM12 6.500a2.500 2.500 0 1 0 0 5 2.500 2.500 0 0 0 0-5',
  edit: 'm3 21 1-5L16 4l4 4L8 20zM13.500 6.500l4 4',
  eye: 'M1 12c3-5 6.5-7 11-7s8 2 11 7c-3 5-6.5 7-11 7s-8-2-11-7zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6',
  eyeOff: 'M1 12c3-5 6.5-7 11-7s8 2 11 7c-3 5-6.5 7-11 7s-8-2-11-7zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6M4 21 20 3',
} as const;

export type IconName = keyof typeof paths;

export function Icon({ name, size = 28, color }: { name: IconName; size?: number; color: string }) {
  return (
    <Svg width={size} height={size} viewBox="0 0 24 24">
      <Path d={paths[name]} stroke={color} strokeWidth={2} strokeLinecap="round" strokeLinejoin="round" fill="none" />
    </Svg>
  );
}

export function FilledUserIcon() {
  return (
    <Svg width={30} height={30} viewBox="0 0 24 24">
      <Path d="M2.5 22c0-6 2.5-9 9.5-9s9.5 3 9.5 9z" fill="#FFF000" stroke="#A8A000" />
      <Circle cx={12} cy={7} r={5} fill="#FFF000" stroke="#A8A000" />
    </Svg>
  );
}

export function ShieldIcon() {
  return (
    <Svg width={30} height={30} viewBox="0 0 24 24">
      <Path d="M12 1.5 21.5 5c0 9-3 14-9.5 17.500C5.500 19 2.500 14 2.500 5z" fill="#FFF000" stroke="#D8CF00" />
      <Path d="M9.5 11V9a2.5 2.5 0 0 1 5 0v2" stroke="#7A7400" strokeWidth={1.5} fill="none" />
      <Rect x={8} y={10.5} width={8} height={6} rx={1} fill="#7A7400" />
    </Svg>
  );
}

const coins = [
  [13, 34],
  [13, 28],
  [13, 22],
  [28, 34],
  [28, 28],
  [28, 22],
  [28, 16],
  [28, 10],
];

export function CoinsIcon() {
  return (
    <Svg width={42} height={42} viewBox="0 0 42 42">
      {coins.map(([x, y]) => (
        <Ellipse key={`${x}-${y}`} cx={x} cy={y} rx={11} ry={5} fill="#FFD34D" stroke="#C78F00" strokeWidth={1.5} />
      ))}
    </Svg>
  );
}

export function CollectedIcon() {
  return (
    <Svg width={36} height={36} viewBox="0 0 24 24">
      <Path d="M2 21c0-6 2.500-9 8-9s8 3 8 9z" fill="#3D8FE0" />
      <Circle cx={10} cy={6.5} r={4.5} fill="#5AA9F0" />
      <Rect x={13} y={13} width={9} height={8} fill="#7BB661" stroke="#4E8A35" />
      <Path d="M13 17h9M16 13v8M19 13v8" stroke="#4E8A35" />
    </Svg>
  );
}
