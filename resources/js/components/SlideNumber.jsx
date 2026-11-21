/** Section index ("01", "02"…): a quiet label in the section's end corner. */
export default function SlideNumber({ n }) {
  return (
    <span aria-hidden="true" className="num label-caps absolute bottom-6 end-6 z-10 text-fg-muted">
      {n}
    </span>
  );
}
