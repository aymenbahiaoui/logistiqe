import Reveal from "./Reveal";

/** Landing section heading: label eyebrow, 20px title, 15px muted description. */
export default function SectionHeading({ eyebrow, title, description, center = false }) {
  return (
    <Reveal className={center ? "text-center" : ""}>
      {eyebrow && <span className="label-caps mb-2 inline-block text-accent-text">{eyebrow}</span>}
      <h2 className="text-title font-semibold text-fg">{title}</h2>
      {description && (
        <p className={`mt-2 max-w-2xl text-heading text-fg-muted ${center ? "mx-auto" : ""}`}>{description}</p>
      )}
    </Reveal>
  );
}
