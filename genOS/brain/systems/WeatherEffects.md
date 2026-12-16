# WeatherEffects

## Purpose
Weather animations and the physics-driven cursor.

## Status
`active`

## Responsibilities
- Rain, snow, storm, fog, cloud, wind, leaf and night sky effects
- Rising, freezing and draining flood water
- Cursor sliding, wind push and floating

## Dependencies
- None

## Runtime References
- `clim8bit-backend/resources/js/components/effects/`

## Invariants
- Leaves never appear at night (inferred from code; confirm)
- The cursor becomes slippery at 5 °C or below, or in snow (inferred from code; confirm)

## Notes
- Fast-changing values such as the water level must stay out of the main page state, or the whole page re-renders.

## Future Changes
- None known.
