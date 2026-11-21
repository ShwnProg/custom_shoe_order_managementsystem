// Shared product photography profile. Inspection and preview rendering use the
// same resolved definition; capture tools must not add independent camera zooms.
export const STUDIO_PRESENTATION = {
  pair: {gapRatio:.2, staggerRatio:.07, toeOut:0},
  defaultView: [-1.2,.95,2.3],
  fieldOfView: 36,
  canonicalPreviews: false,
  framing: {editorFill:.86, previewFill:.86, cardFill:.69},
  lighting: {
    exposure:1.16, background:"#f6f6f5", environmentIntensity:.45,
    hemisphere:{sky:0xffffff,ground:0xc4c4c4,intensity:2.5},
    key:{color:0xffffff,intensity:2.5,position:[3,6,4]},
    fill:{color:0xffffff,intensity:1.2,position:[-4,3,-2]},
    shadowOpacity:.075,
  },
};
export function resolvePresentation(template) {
  const value=template?.presentation || {};
  return {...STUDIO_PRESENTATION,...value,
    pair:{...STUDIO_PRESENTATION.pair,...value.pair},
    framing:{...STUDIO_PRESENTATION.framing,...value.framing},
    lighting:{...STUDIO_PRESENTATION.lighting,...value.lighting},
  };
}
