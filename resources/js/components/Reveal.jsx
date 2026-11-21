/**
 * Former scroll-reveal wrapper. The landing page renders instantly now (no
 * entrance animation, framer-motion removed), so this is a plain element.
 * The props stay accepted so every section keeps working unchanged.
 */
export default function Reveal({ children, className = "", as: Tag = "div" }) {
  return <Tag className={className}>{children}</Tag>;
}
