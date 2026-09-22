import { useTheme } from "../theme/ThemeContext";

export default function Logo({ className = "h-10 w-10", onLight = false }) {
  const { theme } = useTheme();
  const src =
    !onLight && theme === "dark" ? "/images/logodark.png" : "/images/logolight.png";

  return (
    <img
      src={src}
      alt="Intelligence Logistique"
      className={`${className} object-contain`}
    />
  );
}
