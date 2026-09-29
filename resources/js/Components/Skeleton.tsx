/**
 * Stands in for content the portal is still loading from Paddle.
 *
 * The lines are hidden from assistive technology; the wrapper announces
 * the wait once instead.
 */
export function SkeletonLine({ className = "w-48" }: { className?: string }) {
  return (
    <span
      aria-hidden="true"
      className={`block h-4 animate-pulse rounded bg-gray-200 dark:bg-gray-700 ${className}`}
    />
  );
}

interface SkeletonProps {
  label: string;
  /** The width class of each placeholder line. */
  lines?: string[];
  className?: string;
}

export default function Skeleton({ label, lines = ["w-48"], className = "" }: SkeletonProps) {
  return (
    <div role="status" aria-label={label} className={`space-y-2 ${className}`}>
      {lines.map((width, index) => (
        <SkeletonLine key={index} className={width} />
      ))}
    </div>
  );
}
