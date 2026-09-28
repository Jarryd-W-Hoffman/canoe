import { useEffect, useRef, useState } from "react";

/**
 * Keeps a component in the DOM while it transitions out.
 *
 * React removes an element the moment it stops being rendered, which
 * leaves nothing to animate on the way out. This reports two flags: one
 * for whether to render at all, and one for whether the element should
 * be in its visible state, so the same markup can transition both ways.
 */
export function useMountTransition(
  open: boolean,
  duration = 200
): { mounted: boolean; visible: boolean } {
  const [mounted, setMounted] = useState(open);
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    if (!open) {
      // Hiding has to start at once for the exit transition to run; the
      // unmount follows once it has finished.
      // oxlint-disable-next-line react/set-state-in-effect
      setVisible(false);

      const timer = setTimeout(() => setMounted(false), duration);

      return () => clearTimeout(timer);
    }

    setMounted(true);

    // Paint once in the hidden state, so the browser has something to
    // transition from rather than jumping straight to the end state.
    let second: number | undefined;

    const first = requestAnimationFrame(() => {
      second = requestAnimationFrame(() => setVisible(true));
    });

    return () => {
      cancelAnimationFrame(first);

      if (second) {
        cancelAnimationFrame(second);
      }
    };
  }, [open, duration]);

  return { mounted, visible };
}

/**
 * Remembers the last value that was actually set.
 *
 * A dialog is told to close by having its subject taken away, but it is
 * still on screen while it fades, and it should keep showing what it was
 * asking about rather than emptying out mid-transition.
 */
export function useRetainedValue<T>(value: T | null | undefined): T | null | undefined {
  const retained = useRef(value);

  useEffect(() => {
    if (value !== null && value !== undefined) {
      retained.current = value;
    }
  }, [value]);

  // Read during render on purpose: the ref only matters once value has gone,
  // and the effect above has always caught up with it by then.
  // oxlint-disable-next-line react/refs
  return value ?? retained.current;
}
