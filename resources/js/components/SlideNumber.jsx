export default function SlideNumber({ n }) {
  return (
    <span className="absolute bottom-5 right-5 sm:bottom-7 sm:right-7 z-10 flex h-8 w-8 items-center justify-center rounded-md bg-brand-600 text-xs font-bold text-white">
      {n}
    </span>
  );
}
