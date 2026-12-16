import { useState, type ComponentProps } from 'react';
import { FloodEffect } from './FloodEffect';
import { SlipperyCursor } from './SlipperyCursor';

type Props = Omit<ComponentProps<typeof SlipperyCursor>, 'floodLevel'> &
  Pick<ComponentProps<typeof FloodEffect>, 'weatherType'>;

/** Keeps the constantly changing water level here, so it does not re-render the whole page. */
export function FloodAndCursor({ weatherType, ...cursor }: Props) {
  const [floodLevel, setFloodLevel] = useState(0);

  return (
    <>
      <FloodEffect weatherType={weatherType} onWaterLevelChange={setFloodLevel} />
      <SlipperyCursor {...cursor} floodLevel={floodLevel} />
    </>
  );
}
