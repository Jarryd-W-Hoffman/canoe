/**
 * Stands in for content the portal is still loading from Paddle.
 *
 * The lines are hidden from assistive technology; the wrapper announces
 * the wait once instead.
 */
export function SkeletonLine({ className = "w-48" }) {
  return (
    <span
      aria-hidden="true"
      className={`block h-4 animate-pulse rounded bg-gray-200 ${className}`}
    />
  );
}

export default function Skeleton({ label, lines = ["w-48"], className = "" }) {
  return (
    <div role="status" aria-label={label} className={`space-y-2 ${className}`}>
      {lines.map((width, index) => (
        <SkeletonLine key={index} className={width} />
      ))}
    </div>
  );
}
